<?php

/** @noinspection ALL */

use App\Enums\FlagReason;
use App\Models\Act;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Enum;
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
        ->set('category', 'other')
        ->call('save')
        ->assertSee('Reported');
});

it('lets any member report someone else\'s act', function () {
    Notification::fake();
    $act = Act::factory()->create();

    Livewire::actingAs(User::factory()->create())
        ->test('acts.flag', ['act' => $act])
        ->set('category', 'harassment')
        ->call('save')
        ->assertHasNoErrors()
        ->assertNotified('Thank you. Your report was received.')
        ->assertSee('Reported');

    expect($act->flags()->sole())
        ->category->toBe(FlagReason::HARASSMENT)
        ->reason->toBeNull();
});

it('does not let members report their own act', function () {
    $act = Act::factory()->create();

    Livewire::actingAs($act->user)
        ->test('acts.flag', ['act' => $act])
        ->set('category', 'other')
        ->call('save')
        ->assertForbidden();

    expect($act->flags()->count())->toBe(0);
});

it('requires a known category to report an act', function (string $category, string $rule) {
    $act = Act::factory()->create();

    Livewire::actingAs(User::factory()->create())
        ->test('acts.flag', ['act' => $act])
        ->set('category', $category)
        ->call('save')
        ->assertHasErrors(['category' => $rule]);

    expect($act->flags()->count())->toBe(0);
})->with([
    'missing' => ['', 'required'],
    'unknown' => ['boring', Enum::class],
]);

it('limits how many acts a member can report in an hour', function () {
    Notification::fake();
    $member = User::factory()->create();
    foreach (range(1, 10) as $attempt) {
        RateLimiter::hit('report-content:'.$member->id, 3600);
    }
    $act = Act::factory()->create();

    Livewire::actingAs($member)
        ->test('acts.flag', ['act' => $act])
        ->set('category', 'other')
        ->call('save')
        ->assertHasErrors('category');

    expect($act->flags()->count())->toBe(0);
});
