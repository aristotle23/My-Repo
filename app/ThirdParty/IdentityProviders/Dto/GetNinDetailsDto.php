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
