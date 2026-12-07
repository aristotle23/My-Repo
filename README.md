----------------------------------------
NIN LOOKUP LOG TABLE DEFINITION
----------------------------------------

Schema::create('nin_lookup_logs', function (Blueprint $table) {
    $table->id();
    $table->string('first_name');
    $table->text('last_name');
    $table->text('nin')->unique();
    $table->string('nin_hash')->unique();
    $table->text('raw_response');
    $table->text('raw_request');
    $table->string('provider');
    $table->timestamps();
});

----------------------------------------
NIN LOOKUP LOG MODEL
----------------------------------------

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class NinLookupLog extends Model
{
    protected function nin(): Attribute
    {
        return Attribute::make(
            set: fn(string $value) => Crypt::encryptString($value),
        );
    }
    public static function hashNin(string $nin): string {
        return hash_hmac("sha256", $nin,  config("app.key"));
    }
    protected function ninHash(): Attribute
    {
        return Attribute::make(
            set: fn(string $value) => self::hashNin($value)
        );
    }
    protected function rawResponse(): Attribute
    {
        return Attribute::make(
            set: fn(string $value) => Crypt::encryptString($value),
        );
    }
    public static function getNinRecord(string $nin): string | null
    {
        $record = Cache::get(self::getCacheKey($nin));
        if($record) return $record;
        $record = self::where("nin_hash", self::hashNin($nin) )->first();
        if (!$record) {
            return null;
        }
        return Crypt::encryptString(json_encode($record));
    }
    public static function getCacheKey(string $nin): string
    {
        return "nin:lookup:" . $nin;
    }
}

---------------------------------------------------
GET NIN DETAILS DTO
---------------------------------------------------

<?php

namespace App\ThirdParty\IdentityProviders\Dto;

class GetNinDetailsDto
{
    public function __construct(
        public string $first_name,
        public string $last_name,
        public string $nin,
        public string $raw_response,
        public string $raw_request,
        public string $provider,
    ) {}
}

--------------------------------------------------
GET NIN DETAILS ABSTRACT METHOD DEFINITION
-------------------------------------------------

public function getNinDetails(string ...$param): GetNinDetailsDto;

------------------------------------------------
GET NIN DETAILS SERVICE METHOD
------------------------------------------------

public function getNinDetails(array $request): array
{
    $dbRecord = NinLookupLog::getNinRecord($request["nin"]);
    if ( $dbRecord ) return ['source' => 'cache', 'details' => $dbRecord];

    $providerRecord = $this->identityProvider->getNinDetails(...$request);
    if ( strtolower($providerRecord->first_name) != strtolower($request["first_name"]) ||
            strtolower($providerRecord->last_name) != strtolower($request["last_name"])
    ) {
        throw new CustomException("Identity mismatch", 400);
    }
    $dbRecord = [
        "first_name" => $providerRecord->first_name,
        "last_name" => $providerRecord->last_name,
        "nin" => Crypt::encryptString($providerRecord->nin),
        "nin_hash" => NinLookupLog::hashNin( $providerRecord->nin) ,
        "raw_response" => Crypt::encryptString($providerRecord->raw_response) ,
        "raw_request" => $providerRecord->raw_request,
        "provider" => $this->identityProvider->getProviderName()
    ];
    NinLookupLog::upsert( $dbRecord, [ 'nin_hash'], ['first_name', 'last_name', 'raw_response', 'raw_request']);
    $encryptedResponse = Crypt::encryptString(json_encode($dbRecord));
    Cache::put(NinLookupLog::getCacheKey($request["nin"]), $encryptedResponse, now()->addWeek() );
    return ['source' => "provider", 'details' => $encryptedResponse];
}

-----------------------------------------------
GET NIN DETAILS CONTROLLER METHOD
-----------------------------------------------

public function getNinDetails(Request $request){
    $request->validate([
        'nin' => 'required',
        'first_name' => 'required',
        'last_name' => 'required'
    ]);
    return response()->json([
        'status' => true,
        'data' => $this->ids->getNinDetails($request->all()),
        'message' => 'nin records retrieved successfully'
    ]);
}

--------------------------------------------------
GET NIN DETAILS ROUTE
--------------------------------------------------
Route::post("identity/nin", [MonoController::class, "getNinDetails"])->middleware(['throttle:sensitive']);



-------------------------------------------------
GET NIN DETAILS MONO CONCRETE METHOD
-------------------------------------------------
public function getNinDetails(string ...$param): GetNinDetailsDto
{
    $response = $this->httpClient->post('/v3/lookup/nin', [
        'nin' => $param['nin']
    ]);
    if ($response->status() !== 200 || $response->json('status') !== 'successful') {
        Log::info('Mono NIN Details Retrieval Error: ' . $response->body());
        Provider::where("name", $this->getProviderName())->increment('ttl_failed');
        throw new CustomException($response->json('message') ?? 'Failed to retrieve NIN details');
    }
    $responseData =  $response->json('data');
    
    Provider::where(
        "name",
        $this->getProviderName(),
    )->increment("ttl_success");
    
    return new GetNinDetailsDto(
        nin: $responseData['nin'],
        first_name: $responseData['firstname'],
        last_name: $responseData['surname'],
        provider: $this->getProviderName(),
        raw_request: json_encode($param), 
        raw_response: json_encode($responseData)
    );
}