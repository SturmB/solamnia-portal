<?php

namespace App\Rules;

use App\Exceptions\LldapException;
use App\Services\Lldap;
use Carbon\CarbonInterval;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Translation\PotentiallyTranslatedString;
use SensitiveParameter;

class CurrentLldapPassword implements ValidationRule
{
    private const int MAX_ATTEMPTS = 5;

    private const int LOCKOUT_SECONDS = 15 * 60;

    public function __construct(private readonly string $username) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, #[SensitiveParameter] mixed $value, Closure $fail): void
    {
        $key = "current-password:{$this->username}";

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $wait = CarbonInterval::seconds(RateLimiter::availableIn($key))
                ->cascade()
                ->forHumans(['parts' => 1]);
            $fail(__('Too many wrong passwords. Please try again in :wait.', ['wait' => $wait]));

            return;
        }

        try {
            $isCorrect = is_string($value) && app(Lldap::class)->checkPassword($this->username, $value);
        } catch (LldapException $e) {
            report($e);
            $fail(__("We couldn't check your password just now. Please try again in a few minutes."));

            return;
        }

        if (! $isCorrect) {
            RateLimiter::hit($key, self::LOCKOUT_SECONDS);
            $fail('validation.current_password')->translate();
        }
    }
}
