<?php

use App\Models\Act;
use App\Models\Appreciate;
use App\Models\Comment;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\AccountDeleted;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    $this->member = User::factory()->create(['email' => 'leaving@example.com']);
    $this->other = User::factory()->create();

    $this->act = Act::factory()->create(['user_id' => $this->member->id]);
    $this->theirAct = Act::factory()->create(['user_id' => $this->other->id]);
    $this->comment = $this->theirAct->comment($this->member, 'Mine on theirs');
    $this->act->comment($this->other, 'Theirs on mine');
    $this->act->appreciate($this->other);
    $this->theirAct->appreciate($this->member);
    Invitation::factory()->create(['email' => 'leaving@example.com', 'user_id' => $this->other->id]);

    $this->token = $this->member->createToken('phone')->plainTextToken;
});

function deleteOverApi(array $data = []): mixed
{
    return test()->withToken(test()->token)
        ->deleteJson(route('api.user.destroy'), ['password' => 'password', ...$data]);
}

it('deletes the member and everything attached to them', function () {
    deleteOverApi()->assertNoContent();

    expect($this->member->fresh())->toBeNull()
        ->and(Act::withTrashed()->pluck('id')->all())->toBe([$this->theirAct->id])
        ->and(Comment::withTrashed()->count())->toBe(0)
        ->and(Appreciate::withTrashed()->count())->toBe(0)
        ->and(Invitation::withTrashed()->where('email', 'leaving@example.com')->exists())->toBeFalse()
        ->and(DB::table('personal_access_tokens')->count())->toBe(0);

    Notification::assertSentTo(
        new AnonymousNotifiable,
        AccountDeleted::class,
        fn (AccountDeleted $notice, array $channels, AnonymousNotifiable $to): bool => $to->routes['mail'] === 'leaving@example.com',
    );
});

it('can keep posts without the member\'s name', function () {
    deleteOverApi(['keep_posts' => true])->assertNoContent();

    expect($this->member->fresh())
        ->name->toBe('Former member')
        ->email->not->toContain('leaving')
        ->routeNotificationForMail()->toBeNull()
        ->and($this->act->fresh())->not->toBeNull()
        ->and($this->comment->fresh())->not->toBeNull()
        ->and(Appreciate::query()->count())->toBe(2)
        ->and(Invitation::withTrashed()->where('email', 'leaving@example.com')->exists())->toBeFalse()
        ->and(DB::table('personal_access_tokens')->count())->toBe(0);
});

it('needs the right password', function () {
    deleteOverApi(['password' => 'wrong'])->assertJsonValidationErrors('password');

    expect($this->member->fresh())->not->toBeNull();
});

it('refuses a member with a moderation record', function () {
    $this->member->suspend($this->other, null, 'Spam');

    deleteOverApi()->assertForbidden();

    expect($this->member->fresh())->not->toBeNull();
});

it('offers the same choice on the website', function () {
    Livewire::actingAs($this->member)
        ->test('settings.delete-user-form')
        ->set('posts', 'keep')
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($this->member->fresh()->anonymised_at)->not->toBeNull()
        ->and(auth()->check())->toBeFalse();
});
