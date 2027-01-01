<?php

use App\Enums\FlagOutcome;
use App\Filament\Resources\Flags\Pages\ListFlags;
use App\Filament\Resources\Flags\Pages\ViewFlag;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\RelationManagers\ReportsReceivedRelationManager;
use App\Models\Act;
use App\Models\User;
use App\Notifications\ReportReceived;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
    $this->moderator = User::factory()->create()->assignRole('moderator');
    $this->actingAs($this->moderator);
});

it('shows one row per reported item with open items first', function () {
    $open = Act::factory()->create();
    $first = $open->flag(User::factory()->create());
    $latest = $open->flag(User::factory()->create());
    $reviewed = Act::factory()->create();
    $closed = $reviewed->flag(User::factory()->create());
    $reviewed->dismissReports($this->moderator);

    Livewire::test(ListFlags::class)
        ->assertCanSeeTableRecords([$latest, $closed], inOrder: true)
        ->assertCanNotSeeTableRecords([$first])
        ->assertTableColumnStateSet('reports', 2, $latest);
});

it('closes every open report on an item when a moderator hides it', function () {
    $act = Act::factory()->create();
    $first = $act->flag(User::factory()->create());
    $second = $act->flag(User::factory()->create());

    Livewire::test(ViewFlag::class, ['record' => $first->id])
        ->callAction('hide', ['reason' => 'Harassment', 'note' => 'Second time']);

    expect($act->fresh()?->hidden_reason)->toBe('Harassment');
    foreach ([$first, $second] as $flag) {
        expect($flag->fresh())
            ->outcome->toBe(FlagOutcome::HIDDEN)
            ->review_note->toBe('Second time');
    }
});

it('restores an automatically hidden item when its reports are dismissed', function () {
    $act = Act::factory()->create();
    $flags = User::factory(3)->create()->map(fn (User $member) => $act->flag($member));
    expect($act->fresh()?->isHidden())->toBeTrue();

    Livewire::test(ViewFlag::class, ['record' => $flags->last()->id])->callAction('dismiss');

    expect($act->fresh()?->isHidden())->toBeFalse()
        ->and($flags->first()->fresh()?->outcome)->toBe(FlagOutcome::DISMISSED);
});

it('alerts again when a reviewed item is reported again, and does not count old reports', function () {
    $act = Act::factory()->create();
    $act->flag(User::factory()->create());
    $act->flag(User::factory()->create());
    $act->dismissReports($this->moderator);

    $act->flag(User::factory()->create());

    expect($act->fresh()?->isHidden())->toBeFalse();
    Notification::assertSentToTimes($this->moderator, ReportReceived::class, 2);
});

it('shows the item, its reports and the author\'s earlier reports', function () {
    $author = User::factory()->create();
    $reporter = User::factory()->create(['name' => 'Rosalind Reporter']);
    Act::factory()->for($author)->create()->flag($reporter, 'Earlier complaint');
    $flag = Act::factory()->for($author)->create(['title' => 'Latest deed'])->flag($reporter, 'Newer complaint');

    $this->get(ViewFlag::getUrl(['record' => $flag]))
        ->assertOk()
        ->assertSee(['Latest deed', 'Rosalind Reporter', 'Newer complaint', 'Earlier complaint']);
});

it('shows administrators a member\'s report history and count', function () {
    $author = User::factory()->create();
    $flag = Act::factory()->for($author)->create()->flag(User::factory()->create());
    $this->actingAs(User::factory()->create()->assignRole('administrator'));

    Livewire::test(ReportsReceivedRelationManager::class, ['ownerRecord' => $author, 'pageClass' => EditUser::class])
        ->assertCanSeeTableRecords([$flag]);
    Livewire::test(ListUsers::class)
        ->assertTableColumnStateSet('reports_received_count', 1, $author);
});
