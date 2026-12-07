<?php

namespace App\Services;

use App\Exceptions\CustomException;
use App\Models\BvnLookupLog;
use App\Models\NinLookupLog;
use App\ThirdParty\IdentityProviders\Contract\ProviderContract;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Cache;

class IdentityService
{
    public function __construct(private ProviderContract $identityProvider) {}
    public function getBvnDetails(array $request): string
    {
        $dbRecord = BvnLookupLog::getBvnRecord($request["bvn"]);
        if ( $dbRecord ) return $dbRecord;

        $providerRecord = $this->identityProvider->getBvnDetails(...$request);
        
        if (  !$providerRecord || strtolower($providerRecord->first_name) != strtolower($request["first_name"]) &&
                strtolower($providerRecord->last_name) != strtolower($request["last_name"])
        ) {
            throw new CustomException("Identity mismatch", 400);
        }
        
        $dbRecord = BvnLookupLog::create([
            "first_name" => $providerRecord->first_name,
            "last_name" => $providerRecord->last_name,
            "bvn" => $providerRecord->bvn,
            "bvn_hash" => $providerRecord->bvn,
            "raw_response" => $providerRecord->raw_response,
            "raw_request" => $providerRecord->raw_request,
            "provider" => $this->identityProvider->getProviderName()
        ]);
        $encryptedResponse = Crypt::encryptString(json_encode($dbRecord));
        Cache::put(BvnLookupLog::getCacheKey($request["bvn"]), $encryptedResponse );
        return $encryptedResponse;
    }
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
    
    
}