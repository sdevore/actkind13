<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SanctumTokenRequest;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

#[Group('Auth')]
class SanctumTokenController extends Controller
{
    /**
     * An account with two-factor authentication on also needs `code` or `recovery_code`. Without a valid one
     * the response is a 422 naming that field. A recovery code works once.
     *
     * @return array{token: string}
     *
     * @throws ValidationException
     */
    public function __invoke(SanctumTokenRequest $request): array
    {
        $user = User::query()
            ->where('email', $request->email())
            ->first();

        if (! $user || ! Hash::check($request->password(), $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if ($user->isClosed()) {
            throw ValidationException::withMessages(['email' => [$user->restrictionMessage()]]);
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            $this->requireSecondFactor($user, $request);
        }

        return [
            'token' => $user->createToken($request->deviceName())->plainTextToken,
        ];
    }

    /**
     * Only reached once the password is proven, so it never reveals who has two-factor authentication.
     *
     * @throws ValidationException
     */
    private function requireSecondFactor(User $user, SanctumTokenRequest $request): void
    {
        if ($recoveryCode = $request->recoveryCode()) {
            $match = collect($user->recoveryCodes())
                ->first(fn (string $code): bool => hash_equals($code, $recoveryCode));

            if ($match === null) {
                throw ValidationException::withMessages([
                    'recovery_code' => [__('That recovery code is not valid.')],
                ]);
            }

            $user->replaceRecoveryCode($match);

            return;
        }

        $code = $request->code();

        if ($code === null || ! app(TwoFactorAuthenticationProvider::class)->verify(
            Fortify::currentEncrypter()->decrypt($user->two_factor_secret),
            $code,
        )) {
            throw ValidationException::withMessages([
                'code' => [__('Enter the code from your authenticator app.')],
            ]);
        }
    }
}
