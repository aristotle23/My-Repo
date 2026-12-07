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
