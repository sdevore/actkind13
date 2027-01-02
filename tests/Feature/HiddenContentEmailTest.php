<?php

use App\Filament\Resources\Acts\Pages\ListActs;
use App\Models\Act;
use App\Models\Comment;
use App\Models\User;
use App\Notifications\ContentHidden;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
    $this->moderator = User::factory()->create()->assignRole('moderator');
});

it('emails the author when a moderator hides an item from the admin panel', function () {
    $act = Act::factory()->create(['title' => 'Shovelled the path']);
    $this->actingAs($this->moderator);

    Livewire::test(ListActs::class)
        ->callAction(TestAction::make('hide')->table($act), ['reason' => 'Advertising', 'note' => 'Third time']);

    Notification::assertSentTo($act->user, ContentHidden::class, fn (ContentHidden $email) => $email->kind === 'act'
        && $email->excerpt === 'Shovelled the path'
        && $email->reason === 'Advertising'
        && $email->url === route('acts.show', $act));
});

it('says what was hidden and how to appeal, without anything from the reports', function () {
    $comment = Comment::factory()->create(['body' => 'Buy my things']);
    $reporter = User::factory()->create(['name' => 'Nosy Neighbour', 'email' => 'nosy@example.com']);
    $comment->flag($reporter, 'Private report details');

    $comment->upholdReports($this->moderator, 'Advertising', 'Internal note');

    $email = Notification::sent($comment->user, ContentHidden::class)->sole();
    $text = (string) $email->toMail($comment->user)->render();

    expect($text)->toContain('Buy my things', 'Advertising', config('moderation.appeal_email'))
        ->not->toContain('Nosy Neighbour', 'nosy@example.com', 'Private report details', 'Internal note');
});

it('does not email while an item is hidden pending review', function (string $by) {
    $act = Act::factory()->create();
    $reporters = $by === 'moderator' ? collect([$this->moderator]) : User::factory(3)->create();

    $reporters->each(fn (User $reporter) => $act->flag($reporter));

    expect($act->fresh()?->isHidden())->toBeTrue();
    Notification::assertNotSentTo($act->user, ContentHidden::class);
})->with(['members', 'moderator']);

it('does not email when reports are dismissed', function () {
    $act = Act::factory()->create();
    $act->flag(User::factory()->create());

    $act->dismissReports($this->moderator);

    Notification::assertNotSentTo($act->user, ContentHidden::class);
});

it('does not email per item when an account is closed', function () {
    $act = Act::factory()->create();

    $act->user->close($this->moderator, 'Abuse', hidePosts: true);
    $act->refresh()->upholdReports($this->moderator, 'Abuse');

    Notification::assertNotSentTo($act->user, ContentHidden::class);
});

it('emails once however many times the decision is made', function () {
    $act = Act::factory()->create();

    $act->upholdReports($this->moderator, 'Unkind');
    $act->upholdReports($this->moderator, 'Still unkind');

    Notification::assertSentToTimes($act->user, ContentHidden::class, 1);
});

it('leaves out the link when the author cannot open the act', function () {
    $act = Act::factory()->create();
    $comment = Comment::factory()->create(['act_id' => $act->id]);
    $act->hide($this->moderator, 'Unkind');

    $comment->upholdReports($this->moderator, 'Unkind');

    Notification::assertSentTo($comment->user, ContentHidden::class, fn (ContentHidden $email) => $email->url === null);
});
