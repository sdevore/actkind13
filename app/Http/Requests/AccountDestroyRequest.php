<?php

namespace App\Http\Requests;

use App\Concerns\PasswordValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;

class AccountDestroyRequest extends FormRequest
{
    use PasswordValidationRules;

    public function authorize(): bool
    {
        Gate::authorize('deleteOwnAccount', $this->user());

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|Password|string>>
     */
    public function rules(): array
    {
        return [
            'password' => $this->currentPasswordRules(),
            'keep_posts' => ['sometimes', 'boolean'],
        ];
    }
}
