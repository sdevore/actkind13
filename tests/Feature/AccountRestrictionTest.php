<?php

use App\Filament\Resources\Flags\Pages\ViewFlag;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Act;
use App\Models\Comment;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\AccountClosed;
use App\Notifications\AccountSuspended;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
    $this->moderator = User::factory()->create()->assignRole('moderator');
    $this->administrator = User::factory()->create()->assignRole('administrator');
    $this->member = User::factory()->create();
});

function suspendedMember(User $by, ?int $days = 7): User
{
    $member = User::factory()->create();
    $member->suspend($by, $days === null ? null : now()->addDays($days), 'Harassment');

    return $member;
}

it('stops a suspended member posting through the API and says why', function (string $method, string $route, array $payload) {
    $member = suspendedMember($this->moderator);
    $own = Act::factory()->create(['user_id' => $member->id]);
    $other = Act::factory()->create();
    $comment = Comment::factory()->create(['user_id' => $member->id]);
    $parameters = ['own' => $own, 'other' => $other, 'comment' => $comment];
    [$name, $key] = explode(':', $route.':');

    $response = $this->actingAs($member, 'sanctum')
        ->json($method, route($name, $key ? [$parameters[$key]] : []), $payload)
        ->assertForbidden();

    expect($response->json('message'))->toContain('Harassment', config('moderation.appeal_email'));
})->with([
    'new act' => ['POST', 'api.private.acts.store', ['title' => 'A', 'description' => 'B', 'type' => 'did']],
    'edit act' => ['PUT', 'api.private.acts.update:own', ['title' => 'A', 'description' => 'B', 'type' => 'did']],
    'new comment' => ['POST', 'api.private.acts.comments.store:other', ['body' => 'Hello there']],
    'edit comment' => ['PUT', 'api.private.comments.update:comment', ['body' => 'Hello there']],
    'appreciation' => ['POST', 'api.private.acts.appreciations.store:other', []],
]);

it('stops a suspended member reporting or inviting', function () {
    $member = suspendedMember($this->moderator);

    expect($member->can('flag', Act::factory()->create()))->toBeFalse()
        ->and($member->can('flag', Comment::factory()->create()))->toBeFalse()
        ->and($member->can('create', Invitation::class))->toBeFalse();
});

it('stops a suspended member posting through the web components', function () {
    $member = suspendedMember($this->moderator);
    $this->actingAs($member);

    Livewire::test('acts.create')
        ->set('data.title', 'A kind thing')
        ->call('create')
        ->assertForbidden();

    Livewire::test('acts.appreciate', ['act' => Act::factory()->create()])
        ->call('appreciate')
        ->assertForbidden();

    expect($member->acts()->count())->toBe(0)->and($member->appreciates()->count())->toBe(0);
});

it('tells a suspended member on the dashboard and hides the posting form', function () {
    $this->actingAs(suspendedMember($this->moderator))
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Harassment')
        ->assertDontSee('wire:submit="create"', false);

    $this->actingAs($this->member)
        ->get(route('dashboard'))
        ->assertSee('wire:submit="create"', false);
});

it('lets a suspended member post again once the period ends', function () {
    $member = suspendedMember($this->moderator);

    $this->travel(8)->days();

    expect($member->can('create', Act::class))->toBeTrue();
});

it('lets a moderator suspend a reported member for a set period only', function () {
    $flag = Act::factory()->create(['user_id' => $this->member->id])->flag(User::factory()->create());
    $this->actingAs($this->moderator);

    Livewire::test(ViewFlag::class, ['record' => $flag->id])
        ->assertActionHidden('closeAccount')
        ->callAction('suspend', ['length' => 'permanent', 'reason' => 'Spam'])
        ->assertHasFormErrors(['length']);

    expect($this->member->fresh()?->isSuspended())->toBeFalse();

    Livewire::test(ViewFlag::class, ['record' => $flag->id])
        ->callAction('suspend', ['length' => 7, 'reason' => 'Spam']);

    expect($this->member->fresh()?->isSuspended())->toBeTrue();
    Notification::assertSentTo($this->member, AccountSuspended::class);
});

it('only lets staff act on people ranked below them', function () {
    $otherModerator = User::factory()->create()->assignRole('moderator');

    expect($this->moderator->can('suspend', $otherModerator))->toBeFalse()
        ->and($this->moderator->can('suspend', $this->administrator))->toBeFalse()
        ->and($this->moderator->can('suspend', $this->moderator))->toBeFalse()
        ->and($this->administrator->can('close', $otherModerator))->toBeTrue()
        ->and($this->moderator->can('close', $this->member))->toBeFalse();
});

it('does not let a moderator lift or shorten a permanent suspension', function () {
    $member = suspendedMember($this->administrator, days: null);

    expect($this->moderator->can('suspend', $member))->toBeFalse()
        ->and($this->administrator->can('suspend', $member))->toBeTrue();
});

it('signs a closed account out everywhere and keeps its posts', function () {
    $act = Act::factory()->create(['user_id' => $this->member->id]);
    $token = $this->member->createToken('phone')->plainTextToken;
    $this->actingAs($this->administrator);

    Livewire::test(EditUser::class, ['record' => $this->member->id])
        ->callAction('closeAccount', ['reason' => 'Abuse', 'hide_posts' => false]);

    expect($this->member->tokens()->count())->toBe(0)
        ->and($act->fresh())->not->toBeNull()->hidden_at->toBeNull();
    Notification::assertSentTo($this->member, AccountClosed::class);

    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
});

it('ends an open web session for a closed account', function (string $route) {
    $this->actingAs($this->member);
    $this->member->close($this->administrator, 'Abuse');

    $this->withCookie(config('session.cookie'), 'existing')
        ->get(route($route))
        ->assertRedirect(route('login'));

    $this->assertGuest();
})->with(['member page' => 'dashboard', 'cached public page' => 'acts.index']);

it('refuses a closed account at web and API sign-in', function () {
    $this->member->close($this->administrator, 'Abuse');
    $credentials = ['email' => $this->member->email, 'password' => 'password'];

    $this->post(route('login.store'), $credentials)->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->postJson(route('api.sanctum.token'), [...$credentials, 'device_name' => 'phone'])
        ->assertJsonValidationErrors(['email' => 'Abuse']);
});

it('sends a closed account no password reset link', function () {
    $this->member->close($this->administrator, 'Abuse');

    $this->post(route('password.email'), ['email' => $this->member->email]);

    Notification::assertNotSentTo($this->member, ResetPassword::class);
});

it('refuses to register a closed email address again, whatever its capitals', function () {
    $closed = User::factory()->create(['email' => 'Closed@Example.com']);
    $closed->close($this->administrator, 'Abuse');
    $invitation = Invitation::factory()->unused()->create();

    $this->post(route('register.store'), [
        'name' => 'Again',
        'email' => 'closed@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => true,
        'code' => $invitation->code,
    ])->assertSessionHasErrors('email');
});

it('cancels the unused invitations of a closed account', function () {
    $invitation = Invitation::factory()->unused()->create(['user_id' => $this->member->id]);
    $this->member->close($this->administrator, 'Abuse');

    $this->post(route('register.store'), [
        'name' => 'Friend',
        'email' => 'friend@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => true,
        'code' => $invitation->code,
    ])->assertSessionHasErrors('code');
});

it('hides posts on closing when asked and restores only those on reopening', function () {
    $act = Act::factory()->create(['user_id' => $this->member->id]);
    $comment = Comment::factory()->create(['user_id' => $this->member->id]);
    $moderated = Act::factory()->create(['user_id' => $this->member->id]);
    $moderated->hide($this->moderator, 'Unkind');

    $this->member->close($this->administrator, 'Abuse', hidePosts: true);

    expect($act->fresh()?->hidden_reason)->toBe(User::HIDDEN_BY_CLOSURE)
        ->and($comment->fresh()?->hidden_reason)->toBe(User::HIDDEN_BY_CLOSURE);

    $this->member->reopen();

    expect($act->fresh()?->hidden_at)->toBeNull()
        ->and($comment->fresh()?->hidden_at)->toBeNull()
        ->and($moderated->fresh()?->hidden_reason)->toBe('Unkind')
        ->and($this->member->fresh()?->isClosed())->toBeFalse();
});

it('will not delete a member who has a moderation record', function () {
    $reported = User::factory()->create();
    Act::factory()->create(['user_id' => $reported->id])->flag(User::factory()->create());
    $this->actingAs($this->administrator);

    Livewire::test(EditUser::class, ['record' => $reported->id])->assertActionHidden('delete');

    Livewire::test(ListUsers::class)
        ->selectTableRecords([$reported->id, $this->member->id])
        ->callAction(TestAction::make('delete')->table()->bulk());

    expect($reported->fresh())->not->toBeNull()
        ->and($this->member->fresh())->toBeNull();
});
