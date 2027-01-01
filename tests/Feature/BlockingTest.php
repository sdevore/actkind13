<?php

use App\Livewire\Settings\BlockedMembers;
use App\Models\Act;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    $this->blocker = User::factory()->create();
    $this->blocked = User::factory()->create();
    $this->mine = Act::factory()->create(['user_id' => $this->blocker->id]);
    $this->theirs = Act::factory()->create(['user_id' => $this->blocked->id]);
    $this->third = Act::factory()->create();
    $this->third->comment($this->blocked, 'Words from the blocked member');
    $this->blocker->block($this->blocked);
});

function tokenFor(User $user): string
{
    return $user->createToken('phone')->plainTextToken;
}

it('hides the blocked member\'s acts and comments from the blocker in the API', function (string $route) {
    $this->withToken(tokenFor($this->blocker));

    expect($this->getJson(route($route))->json('data.*.id'))
        ->toContain($this->third->id)
        ->not->toContain($this->theirs->id);

    $this->getJson(route('api.private.acts.show', $this->theirs))->assertNotFound();
    $this->getJson(route('api.private.acts.show', $this->third))
        ->assertJsonPath('data.comments', [])
        ->assertJsonPath('data.comments_count', 0);
})->with(['api.private.acts.index', 'api.guest.acts.index']);

it('hides them on the website too', function () {
    $this->actingAs($this->blocker);

    $this->get(route('acts.index'))->assertOk()->assertDontSee($this->theirs->title);
    $this->get(route('acts.show', $this->theirs))->assertNotFound();
    $this->get(route('acts.show', $this->third))->assertOk()->assertDontSee('Words from the blocked member');
});

it('stops the blocked member commenting on or appreciating the blocker\'s acts', function () {
    $this->withToken(tokenFor($this->blocked));

    $this->postJson(route('api.private.acts.comments.store', $this->mine), ['body' => 'Hello'])->assertForbidden();
    $this->postJson(route('api.private.acts.appreciations.store', $this->mine))->assertForbidden();

    expect($this->mine->comments()->count())->toBe(0)
        ->and($this->mine->appreciates()->count())->toBe(0);
});

it('does not tell the blocked member', function () {
    $this->actingAs($this->blocked)
        ->get(route('acts.show', $this->mine))
        ->assertOk()
        ->assertDontSee('Add Comment')
        ->assertDontSee('blocked');
});

it('blocks, lists and unblocks through the API', function () {
    $other = User::factory()->create();
    $this->withToken(tokenFor($this->blocker));

    $this->postJson(route('api.private.users.block.store', $other))->assertCreated();
    $this->postJson(route('api.private.users.block.store', $other))->assertOk();

    $this->getJson(route('api.private.blocks.index'))
        ->assertJsonCount(2, 'data')
        ->assertJsonMissingPath('data.0.email');

    $this->deleteJson(route('api.private.users.block.destroy', $other))->assertNoContent();

    expect($this->blocker->hasBlocked($other))->toBeFalse();
});

it('does not let members block themselves', function () {
    $this->withToken(tokenFor($this->blocker))
        ->postJson(route('api.private.users.block.store', $this->blocker))
        ->assertForbidden();
});

it('blocks from the website', function () {
    $author = User::factory()->create();

    Livewire::actingAs($this->blocker)
        ->test('members.block', ['member' => $author, 'returnTo' => route('acts.index')])
        ->call('block')
        ->assertRedirect(route('acts.index'));

    expect($this->blocker->hasBlocked($author))->toBeTrue();
});

it('unblocks from settings', function () {
    Livewire::actingAs($this->blocker)
        ->test(BlockedMembers::class)
        ->assertSee($this->blocked->name)
        ->call('unblock', $this->blocked->id)
        ->assertDontSee($this->blocked->name);

    expect($this->blocker->hasBlocked($this->blocked))->toBeFalse();
});
