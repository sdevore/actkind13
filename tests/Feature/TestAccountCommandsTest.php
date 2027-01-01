<?php

use App\Models\Act;
use App\Models\Appreciate;
use App\Models\BannedEmail;
use App\Models\Comment;
use App\Models\Flag;
use App\Models\Invitation;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createTestAccounts(array $options = []): mixed
{
    return test()->artisan('test-accounts:create', [
        '--email' => 'tester@example.com',
        '--blocked-email' => 'blocked@example.com',
        '--password' => 'secret-password',
        ...$options,
    ]);
}

function testAccount(string $key, string $mailbox = 'tester'): User
{
    return User::query()->where('email', "{$mailbox}+test-{$key}@example.com")->sole();
}

it('prompts for both base addresses and the password, and creates each kind of account', function () {
    $this->artisan('test-accounts:create')
        ->expectsQuestion('Base email for test accounts', 'tester@example.com')
        ->expectsQuestion('Base email for blocked test accounts', 'blocked@example.com')
        ->expectsQuestion('Password for every test account', 'secret-password')
        ->assertSuccessful();

    expect(User::query()->where('is_test_account', true)->count())->toBe(11)
        ->and(testAccount('admin')->hasRole('administrator'))->toBeTrue()
        ->and(testAccount('moderator')->hasRole('moderator'))->toBeTrue()
        ->and(testAccount('twofactor')->hasEnabledTwoFactorAuthentication())->toBeTrue()
        ->and(testAccount('member1')->inviterId())->toBe(testAccount('admin')->id);

    $this->post(route('login.store'), ['email' => testAccount('close', 'blocked')->email, 'password' => 'secret-password']);

    $this->assertAuthenticated();
});

it('resets existing test accounts instead of adding more', function () {
    createTestAccounts()->assertSuccessful();
    testAccount('close', 'blocked')->close(testAccount('admin'), 'Testing');

    createTestAccounts()->assertSuccessful();

    expect(User::query()->count())->toBe(11)
        ->and(Invitation::query()->count())->toBe(11)
        ->and(testAccount('close', 'blocked')->isClosed())->toBeFalse()
        ->and(BannedEmail::query()->count())->toBe(0);
});

it('refuses addresses that would ban each other or take over a real account', function () {
    createTestAccounts(['--blocked-email' => 'tester+blocked@example.com'])->assertFailed();

    User::factory()->create(['email' => 'tester+test-admin@example.com']);
    createTestAccounts()->assertFailed();

    expect(User::query()->count())->toBe(1);
});

it('removes the accounts and everything testing did, leaving real data as it was', function () {
    $real = User::factory()->create();
    $act = Act::factory()->create(['user_id' => $real->id]);
    createTestAccounts()->assertSuccessful();

    $testAct = Act::factory()->create(['user_id' => testAccount('member1')->id]);
    $testAct->comment($real, 'A real comment on a test act');
    $act->comment(testAccount('member1'), 'A test comment on a real act');
    $act->appreciate(testAccount('member2'));

    // Three test reports hide the real act automatically.
    foreach (['member1', 'member2', 'member3'] as $key) {
        $act->flag(testAccount($key));
    }

    expect($act->refresh()->isHidden())->toBeTrue()
        ->and($real->notifications()->count())->toBe(1);

    testAccount('close', 'blocked')->close(testAccount('admin'), 'Testing');
    testAccount('keep')->anonymise();

    $this->post(route('register.store'), [
        'name' => 'Registered While Testing',
        'email' => 'someone@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
        'terms' => true,
        'code' => Invitation::query()->whereNull('joined_id')->sole()->code,
    ])->assertSessionHasNoErrors();

    $this->artisan('test-accounts:remove', ['--force' => true])->assertSuccessful();

    expect(User::query()->pluck('id')->all())->toBe([$real->id])
        ->and(Act::withTrashed()->pluck('id')->all())->toBe([$act->id])
        ->and($act->refresh()->isHidden())->toBeFalse()
        ->and(Comment::withTrashed()->count())->toBe(0)
        ->and(Appreciate::withTrashed()->count())->toBe(0)
        ->and(Flag::withTrashed()->count())->toBe(0)
        ->and(Invitation::withTrashed()->count())->toBe(0)
        ->and(BannedEmail::query()->count())->toBe(0)
        ->and($real->notifications()->count())->toBe(0);
});

it('asks before removing anything', function () {
    createTestAccounts()->assertSuccessful();

    $this->artisan('test-accounts:remove')
        ->expectsConfirmation('Permanently delete these 11 accounts and everything they made?', 'no')
        ->assertFailed();

    expect(User::query()->count())->toBe(11);
});
