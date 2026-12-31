<?php

/** @noinspection ALL */

use App\Enums\FlagReason;
use App\Models\Comment;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Enum;
use Livewire\Livewire;

it('renders successfully', function () {
    $comment = Comment::factory()->create();
    Livewire::test('comments.flag', ['comment' => $comment])
        ->assertStatus(200);
})->group('components');

it('does not reveal who reported a comment or how many did', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
    $reporter = User::factory()->create(['name' => 'Rosalind Reporter'])->assignRole('moderator');
    $comment = Comment::factory()->create();
    $comment->flag($reporter, 'This is not kind at all');

    Livewire::actingAs(User::factory()->create()->assignRole('moderator'))
        ->test('comments.flag', ['comment' => $comment])
        ->assertDontSee('Rosalind Reporter')
        ->assertDontSee('Reported');
});

it('shows a reporter that they have reported a comment', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
    $moderator = User::factory()->create()->assignRole('moderator');
    $comment = Comment::factory()->create();

    Livewire::actingAs($moderator)
        ->test('comments.flag', ['comment' => $comment])
        ->assertDontSee('Reported')
        ->set('category', 'other')
        ->call('save')
        ->assertSee('Reported');
});

it('lets any member report someone else\'s comment', function () {
    Notification::fake();
    $comment = Comment::factory()->create();

    Livewire::actingAs(User::factory()->create())
        ->test('comments.flag', ['comment' => $comment])
        ->set('category', 'harassment')
        ->call('save')
        ->assertHasNoErrors()
        ->assertNotified('Thank you. Your report was received.')
        ->assertSee('Reported');

    expect($comment->flags()->sole())
        ->category->toBe(FlagReason::HARASSMENT)
        ->reason->toBeNull();
});

it('does not let members report their own comment', function () {
    $comment = Comment::factory()->create();

    Livewire::actingAs($comment->user)
        ->test('comments.flag', ['comment' => $comment])
        ->set('category', 'other')
        ->call('save')
        ->assertForbidden();

    expect($comment->flags()->count())->toBe(0);
});

it('requires a known category to report a comment', function (string $category, string $rule) {
    $comment = Comment::factory()->create();

    Livewire::actingAs(User::factory()->create())
        ->test('comments.flag', ['comment' => $comment])
        ->set('category', $category)
        ->call('save')
        ->assertHasErrors(['category' => $rule]);

    expect($comment->flags()->count())->toBe(0);
})->with([
    'missing' => ['', 'required'],
    'unknown' => ['boring', Enum::class],
]);

it('limits how many comments a member can report in an hour', function () {
    Notification::fake();
    $member = User::factory()->create();
    foreach (range(1, 10) as $attempt) {
        RateLimiter::hit('report-content:'.$member->id, 3600);
    }
    $comment = Comment::factory()->create();

    Livewire::actingAs($member)
        ->test('comments.flag', ['comment' => $comment])
        ->set('category', 'other')
        ->call('save')
        ->assertHasErrors('category');

    expect($comment->flags()->count())->toBe(0);
});

it('warns instead of opening the form when the comment is already flagged', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
    $moderator = User::factory()->create()->assignRole('moderator');
    $comment = Comment::factory()->create();
    $comment->flag($moderator, 'This is not kind at all');

    Livewire::actingAs($moderator)
        ->test('comments.flag', ['comment' => $comment])
        ->call('toggleFlagForm')
        ->assertSet('showFlagForm', false)
        ->assertNotified('You have already flagged this comment');
});
