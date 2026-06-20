<?php

namespace App\Rules;

use App\Services\UserEmailService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class UniquePlatformUserEmail implements ValidationRule
{
    public function __construct(
        protected ?int $ignoreUserId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        if (! app(UserEmailService::class)->isAvailable($value, $this->ignoreUserId)) {
            $fail('This email address is already registered. Each account must have a unique email across the platform.');
        }
    }
}
