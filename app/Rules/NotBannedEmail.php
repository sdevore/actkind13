<?php

namespace App\Rules;

use App\Models\BannedEmail;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Refuses an invitation without saying why.
 */
class NotBannedEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (BannedEmail::isBanned((string) $value)) {
            $fail(__('We cannot send an invitation to this address.'));
        }
    }
}
