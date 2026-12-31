<?php

/** @noinspection ALL */

use App\Models\Act;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

it('renders successfully', function () {
    $act = Act::factory()->create();
    Livewire::test('acts.flag', ['act' => $act])
        ->assertStatus(200);
})->group('components');

it('does not reveal who reported an act or how many did', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
    $reporter = User::factory()->create(['name' => 'Rosalind Reporter'])->assignRole('moderator');
    $act = Act::factory()->create();
    $act->flag($reporter, 'This is not kind at all');

    Livewire::actingAs(User::factory()->create()->assignRole('moderator'))
        ->test('acts.flag', ['act' => $act])
        ->assertDontSee('Rosalind Reporter')
        ->assertDontSee('Reported');
});

it('shows a reporter that they have reported an act', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
    $moderator = User::factory()->create()->assignRole('moderator');
    $act = Act::factory()->create();

    Livewire::actingAs($moderator)
        ->test('acts.flag', ['act' => $act])
        ->assertDontSee('Reported')
        ->set('reason', 'This is not kind at all')
        ->call('save')
        ->assertSee('Reported');
});

it('does not let members flag a act', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $act = Act::factory()->create();

    Livewire::actingAs(User::factory()->create())
        ->test('acts.flag', ['act' => $act])
        ->set('reason', 'This is not kind at all')
        ->call('save')
        ->assertForbidden();

    expect($act->flags()->count())->toBe(0);
});

it('lets moderators flag a act with a reason', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
    $act = Act::factory()->create();

    Livewire::actingAs(User::factory()->create()->assignRole('moderator'))
        ->test('acts.flag', ['act' => $act])
        ->set('reason', 'This is not kind at all')
        ->call('save')
        ->assertHasNoErrors();

    expect($act->flags()->sole()->reason)->toBe('This is not kind at all');
});

it('requires a reason to flag a act', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
    $act = Act::factory()->create();

    Livewire::actingAs(User::factory()->create()->assignRole('moderator'))
        ->test('acts.flag', ['act' => $act])
        ->call('save')
        ->assertHasErrors(['reason' => 'required']);

    expect($act->flags()->count())->toBe(0);
});
