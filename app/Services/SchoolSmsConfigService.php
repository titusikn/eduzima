<?php

namespace App\Services;

use App\Models\School;

class SchoolSmsConfigService
{
    public function __construct(
        protected SchoolConfigurationService $configuration,
    ) {}

    public function smsSettings(School $school): array
    {
        return array_merge(
            $this->configuration->defaultSms(),
            $this->configuration->getCachedSettings($school)['sms'] ?? [],
        );
    }

    public function hasConfiguredSms(School $school): bool
    {
        $sms = $this->smsSettings($school);

        if (! ($sms['enabled'] ?? false)) {
            return false;
        }

        return filled($sms['api_key'] ?? null) && filled($sms['sender_id'] ?? null);
    }
}
