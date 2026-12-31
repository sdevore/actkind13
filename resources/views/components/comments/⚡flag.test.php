<?php

/** @noinspection ALL */

use App\Models\Comment;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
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
        ->set('reason', 'This is not kind at all')
        ->call('save')
        ->assertSee('Reported');
});

it('does not let members flag a comment', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $comment = Comment::factory()->create();

    Livewire::actingAs(User::factory()->create())
        ->test('comments.flag', ['comment' => $comment])
        ->set('reason', 'This is not kind at all')
        ->call('save')
        ->assertForbidden();

    expect($comment->flags()->count())->toBe(0);
});

it('lets moderators flag a comment with a reason', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
    $comment = Comment::factory()->create();

    Livewire::actingAs(User::factory()->create()->assignRole('moderator'))
        ->test('comments.flag', ['comment' => $comment])
        ->set('reason', 'This is not kind at all')
        ->call('save')
        ->assertHasNoErrors();

    expect($comment->flags()->sole()->reason)->toBe('This is not kind at all');
});

it('requires a reason to flag a comment', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
    $comment = Comment::factory()->create();

    Livewire::actingAs(User::factory()->create()->assignRole('moderator'))
        ->test('comments.flag', ['comment' => $comment])
        ->call('save')
        ->assertHasErrors(['reason' => 'required']);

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
