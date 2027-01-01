<?php

use App\Filament\Resources\Acts\Pages\ListActs;
use App\Models\Act;
use App\Models\Comment;
use App\Models\User;
use App\Notifications\ReportReceived;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
});

function reportTimes(Act|Comment $item, int $times): void
{
    User::factory($times)->create()->each(fn (User $member) => $item->flag($member));
}

it('hides an item once three members report it and urgently alerts moderators', function (string $model) {
    $moderator = User::factory()->create()->assignRole('moderator');
    $item = $model::factory()->create();

    reportTimes($item, 2);
    expect($item->isHidden())->toBeFalse();

    reportTimes($item, 1);

    expect($item->fresh()?->isHidden())->toBeTrue()
        ->and($item->fresh()?->hidden_by)->toBeNull();
    Notification::assertSentTo($moderator, ReportReceived::class, fn (ReportReceived $alert) => $alert->autoHidden);
})->with([Act::class, Comment::class]);

it('hides an item at once when a moderator reports it, without alerting anyone', function () {
    $moderator = User::factory()->create()->assignRole('moderator');
    $act = Act::factory()->create();

    $act->flag($moderator);

    expect($act->fresh()?->isHidden())->toBeTrue()
        ->and($act->fresh()?->hidden_by)->toBe($moderator->id);
    Notification::assertNothingSent();
});

it('needs three new reports to hide a restored item again', function () {
    $act = Act::factory()->create();
    reportTimes($act, 3);

    $act->unhide();
    reportTimes($act, 2);
    expect($act->fresh()->isHidden())->toBeFalse();

    reportTimes($act, 1);
    expect($act->fresh()->isHidden())->toBeTrue();
});

it('leaves a hidden act out of every feed and page for other people', function () {
    $act = Act::factory()->create(['title' => 'Concealed deed']);
    $act->hide(null, 'Under review');
    $this->get(route('home'))->assertDontSee('Concealed deed');
    $this->get(route('acts.index'))->assertDontSee('Concealed deed');
    $this->get(route('acts.show', $act))->assertNotFound();
    $this->getJson(route('api.guest.acts.index'))->assertJsonCount(0, 'data');
    $this->getJson(route('api.guest.acts.show', $act))->assertNotFound();

    Sanctum::actingAs(User::factory()->create());
    $this->getJson(route('api.private.acts.index'))->assertJsonCount(0, 'data');
    $this->getJson(route('api.private.acts.show', $act))->assertNotFound();
    $this->postJson(route('api.private.acts.comments.store', $act), ['body' => 'Hello there'])->assertNotFound();
    $this->postJson(route('api.private.acts.appreciations.store', $act))->assertNotFound();
});

it('shows the author that their act is hidden and how to appeal', function () {
    $act = Act::factory()->create();
    $act->hide(null, 'Under review');

    $this->actingAs($act->user)
        ->get(route('acts.show', $act))
        ->assertSee('Only you can see this.')
        ->assertSee('Under review')
        ->assertSee('community@ActKind.online');
});

it('leaves a hidden comment out of the page and the count for everyone but its author', function () {
    $act = Act::factory()->create();
    $comment = Comment::factory()->create(['act_id' => $act->id, 'body' => 'Concealed remark']);
    $comment->hide(null, 'Under review');

    Livewire::actingAs(User::factory()->create())
        ->test('comments.comment-list', ['act' => $act])
        ->assertDontSee('Concealed remark');
    Livewire::actingAs($comment->user)
        ->test('comments.comment-list', ['act' => $act])
        ->assertSee('Concealed remark')
        ->assertSee('Only you can see this.');

    expect(Act::query()->withEngagementCounts()->find($act->id)->comments_count)->toBe(0);
});

it('lets moderators hide and unhide from the admin panel', function () {
    $act = Act::factory()->create();
    $this->actingAs(User::factory()->create()->assignRole('moderator'));

    Livewire::test(ListActs::class)
        ->callTableAction('hide', $act, data: ['reason' => 'Harassment'])
        ->assertHasNoTableActionErrors();
    expect($act->fresh()?->isHidden())->toBeTrue()
        ->and($act->fresh()?->hidden_reason)->toBe('Harassment');

    Livewire::test(ListActs::class)->callTableAction('dismiss', $act);
    expect($act->fresh()->isHidden())->toBeFalse();
});
