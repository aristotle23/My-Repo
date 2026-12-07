<?php
namespace App\ThirdParty\IdentityProviders\Contract;

use App\ThirdParty\IdentityProviders\Dto\GetBvnDetailsDto;
use App\ThirdParty\IdentityProviders\Dto\GetNinDetailsDto;



interface ProviderContract {
    public function getBvnDetails( string ...$param): GetBvnDetailsDto;
    public function getProviderName(): string;
    public function getNinDetails(string ...$param): GetNinDetailsDto;
}