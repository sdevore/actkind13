<?php

use App\Enums\FlagReason;
use App\Models\Act;
use App\Models\Comment;
use App\Models\Flag;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->member = User::factory()->create();
    $this->act = Act::factory()->create();
    $this->comment = Comment::factory()->create(['act_id' => $this->act->id]);
    $this->withToken($this->member->createToken('phone')->plainTextToken);
});

it('reports an act or a comment once', function (string $kind) {
    $item = $this->{$kind};
    $url = route("api.private.{$kind}s.reports.store", $item);

    $this->postJson($url, ['category' => 'harassment', 'details' => 'Please look'])
        ->assertCreated()
        ->assertExactJson(['has_reported' => true]);
    $this->postJson($url, ['category' => 'other'])->assertOk();

    expect($item->flags()->sole())
        ->category->toBe(FlagReason::HARASSMENT)
        ->reason->toBe('Please look')
        ->user_id->toBe($this->member->id);
})->with(['act', 'comment']);

it('validates the category and details', function () {
    $this->postJson(route('api.private.acts.reports.store', $this->act), ['category' => 'nope', 'details' => str_repeat('a', 256)])
        ->assertJsonValidationErrors(['category', 'details']);
});

it('refuses reports of your own content and from suspended members', function () {
    $own = Act::factory()->create(['user_id' => $this->member->id]);
    $this->postJson(route('api.private.acts.reports.store', $own), ['category' => 'other'])->assertForbidden();

    $this->member->suspend(User::factory()->create(), null, 'Spamming');
    // The guard keeps the member it resolved for the previous request.
    app('auth')->forgetGuards();
    $this->postJson(route('api.private.acts.reports.store', $this->act), ['category' => 'other'])->assertForbidden();

    expect(Flag::query()->count())->toBe(0);
});

it('does not find hidden content or comments on a hidden act', function () {
    $this->act->hide(null, 'Under review');

    $this->postJson(route('api.private.acts.reports.store', $this->act), ['category' => 'other'])->assertNotFound();
    $this->postJson(route('api.private.comments.reports.store', $this->comment), ['category' => 'other'])->assertNotFound();
});

it('allows ten reports an hour', function () {
    Act::factory(10)->create()->each(
        fn (Act $act) => $this->postJson(route('api.private.acts.reports.store', $act), ['category' => 'other'])->assertCreated(),
    );

    $this->postJson(route('api.private.acts.reports.store', $this->act), ['category' => 'other'])->assertTooManyRequests();
});

it('tells members only about their own report', function () {
    Flag::factory()->create([
        'flaggable_id' => $this->act->id,
        'flaggable_type' => $this->act->getMorphClass(),
        'flagged_user_id' => $this->act->user_id,
    ]);
    $this->comment->flag($this->member);

    $this->getJson(route('api.private.acts.show', $this->act))
        ->assertJsonPath('data.has_reported', false)
        ->assertJsonPath('data.comments.0.has_reported', true);

    $this->act->flag($this->member);

    foreach (['api.private.acts.show', 'api.guest.acts.show'] as $route) {
        $this->getJson(route($route, $this->act))->assertJsonPath('data.has_reported', true);
    }

    foreach (['api.private.acts.index', 'api.guest.acts.index'] as $route) {
        expect($this->getJson(route($route))->json('data.*.has_reported'))->toContain(true);
    }
});

it('says nothing about reports to guests', function () {
    $this->flushHeaders()
        ->getJson(route('api.guest.acts.show', $this->act))
        ->assertJsonMissingPath('data.has_reported');
});
