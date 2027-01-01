<?php

use App\Models\Act;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

it('renders successfully', function () {
    $comment = Comment::factory()->create();
    Livewire::test('comments.flag', ['comment' => $comment])
        ->assertStatus(200);
})->group('components');

it('never renders reporter names or avatars', function (string $component, string $model) {
    Notification::fake();
    $flagger = User::factory()->create(['name' => 'Jane Doe']);
    $flagger->givePermissionTo(Permission::findOrCreate('flag acts'), Permission::findOrCreate('flag comments'));
    $flaggable = $model::factory()->create();
    $flaggable->flag($flagger, 'Inappropriate content');

    Livewire::actingAs($flagger)
        ->test($component, [lcfirst(class_basename($model)) => $flaggable->fresh()])
        ->assertSee('Reported')
        ->assertDontSee('Jane Doe')
        ->assertDontSeeHtml('data-flux-avatar');
})->with([
    'act' => ['acts.flag', Act::class],
    'comment' => ['comments.flag', Comment::class],
])->group('components');
