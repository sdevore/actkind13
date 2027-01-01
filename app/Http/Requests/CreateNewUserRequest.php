<?php

namespace App\Http\Requests;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CreateNewUserRequest extends FormRequest
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->profileRules(),
            'email' => [...$this->emailRules(), $this->notAClosedAccount()],
            'password' => $this->passwordRules(),
            'terms' => ['required', 'accepted'],
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::exists('invitations', 'code')
                    ->whereNull('joined_id')
                    ->whereNull('deleted_at')
                    // A closed account's unused invitations stop working.
                    ->where(fn (Builder $query) => $query->whereNotExists(fn (Builder $closed) => $closed
                        ->from('users')
                        ->whereColumn('users.id', 'invitations.user_id')
                        ->whereNotNull('users.closed_at'))),
            ],
        ];
    }

    /**
     * The unique rule is case sensitive on the production database, so a closed member could otherwise return
     * by capitalising their address differently.
     */
    private function notAClosedAccount(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $isClosed = User::query()
                ->whereNotNull('closed_at')
                ->whereRaw('lower(email) = ?', [Str::lower((string) $value)])
                ->exists();

            if ($isClosed) {
                $fail(__('validation.unique', ['attribute' => 'email']));
            }
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.exists' => __('This invitation code is invalid or has already been used.'),
            'terms.required' => __('Please accept the Terms of Service to create an account.'),
        ];
    }
}
