<?php

use App\Models\User;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->secret = (new Google2FA)->generateSecretKey();
    $this->user = User::factory()->withTwoFactor()->create(['two_factor_secret' => encrypt($this->secret)]);
});

/**
 * @param  array<string, string>  $extra
 */
function requestToken(User $user, array $extra = [], string $password = 'password'): TestResponse
{
    return test()->postJson(route('api.sanctum.token'), [
        'email' => $user->email,
        'password' => $password,
        'device_name' => 'phone',
        ...$extra,
    ]);
}

it('issues no token until a code is supplied', function () {
    requestToken($this->user)->assertJsonValidationErrors(['code' => 'authenticator app']);

    expect($this->user->tokens()->count())->toBe(0);
});

it('issues a token for the current code', function () {
    requestToken($this->user, ['code' => (new Google2FA)->getCurrentOtp($this->secret)])
        ->assertOk()
        ->assertJsonStructure(['token']);
});

it('rejects a wrong code', function () {
    $wrong = (new Google2FA)->getCurrentOtp($this->secret) === '000000' ? '111111' : '000000';

    requestToken($this->user, ['code' => $wrong])->assertJsonValidationErrors(['code']);

    expect($this->user->tokens()->count())->toBe(0);
});

it('accepts a recovery code only once', function () {
    requestToken($this->user, ['recovery_code' => 'recovery-code-1'])->assertOk();

    requestToken($this->user, ['recovery_code' => 'recovery-code-1'])
        ->assertJsonValidationErrors(['recovery_code']);

    expect($this->user->tokens()->count())->toBe(1);
});

it('does not reveal two-factor status to someone without the password', function () {
    requestToken($this->user, password: 'wrong-password')
        ->assertJsonValidationErrors(['email'])
        ->assertJsonMissingValidationErrors(['code']);
});
