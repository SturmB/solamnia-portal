<?php

namespace App\Rules;

use App\Services\Lldap;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class CurrentLldapPassword implements ValidationRule
{
    public function __construct(private readonly string $username) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! app(Lldap::class)->checkPassword($this->username, $value)) {
            $fail('validation.current_password')->translate();
        }
    }
}
