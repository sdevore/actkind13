<?php

use App\Filament\Resources\BannedEmails\Pages\ListBannedEmails;
use App\Filament\Resources\Flags\Pages\ViewFlag;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Act;
use App\Models\BannedEmail;
use App\Models\Invitation;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    Mail::fake();
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->administrator = User::factory()->create()->assignRole('administrator');
    $this->inviter = User::factory()->create();
    $this->member = User::factory()->create(['email' => 'trouble@example.com']);
    Invitation::factory()->create(['user_id' => $this->inviter->id, 'joined_id' => $this->member->id]);
});

function register(string $email): mixed
{
    return test()->post(route('register.store'), [
        'name' => 'Returning',
        'email' => $email,
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => true,
        'code' => Invitation::factory()->unused()->create()->code,
    ]);
}

it('records a closed account without its address or name, and lifts that on reopening', function () {
    $this->member->close($this->administrator, 'Abuse');

    $entry = BannedEmail::query()->sole();

    expect($entry)
        ->invited_by->toBe($this->inviter->id)
        ->reason->toBe('Abuse')
        ->and(json_encode($entry->getAttributes()))->not->toContain('trouble', $this->member->name);

    $this->member->reopen();

    expect(BannedEmail::query()->count())->toBe(0);
});

it('refuses registration under another spelling of a banned address', function (string $email) {
    $this->member->close($this->administrator, 'Abuse');

    register($email)->assertSessionHasErrors(['email' => __('validation.unique', ['attribute' => 'email'])]);
})->with(['TROUBLE@Example.com', 'trouble+again@example.com']);

it('allows the address again once the entry expires', function () {
    BannedEmail::ban($this->member, 'Abuse');
    $this->member->delete();

    $this->travel(2)->years();

    register('trouble+new@example.com')->assertSessionHasNoErrors();

    $this->artisan('model:prune', ['--model' => [BannedEmail::class]]);

    expect(BannedEmail::query()->count())->toBe(0);
});

it('records a suspended member who is deleted, but nobody else', function () {
    $this->inviter->delete();

    expect(BannedEmail::query()->count())->toBe(0);

    $this->member->suspend($this->administrator, now()->addDay(), 'Spam');
    $this->member->delete();

    expect(BannedEmail::isBanned('trouble@example.com'))->toBeTrue();
});

it('records a member with upheld reports who is deleted', function () {
    $act = Act::factory()->create(['user_id' => $this->member->id]);
    $act->flag($this->inviter);
    $act->upholdReports($this->administrator, 'Unkind');

    $this->member->delete();

    expect(BannedEmail::isBanned('trouble@example.com'))->toBeTrue();
});

it('refuses to send an invitation to a banned address', function () {
    BannedEmail::ban($this->member, 'Abuse');

    Livewire::actingAs($this->inviter)
        ->test('invitations.create')
        ->fillForm(['name' => 'Again', 'email' => 'trouble+2@example.com', 'message' => 'Hello'])
        ->call('create')
        ->assertHasFormErrors(['email']);

    Invitation::factory()->create(['email' => 'trouble@example.com'])->send();

    Mail::assertNothingOutgoing();
});

it('lets administrators find an entry by address and remove it', function () {
    BannedEmail::ban($this->member, 'Abuse');
    $other = BannedEmail::factory()->create();
    $entry = BannedEmail::query()->whereKeyNot($other->id)->sole();

    Livewire::actingAs($this->administrator)
        ->test(ListBannedEmails::class)
        ->searchTable('Trouble@example.com')
        ->assertCanSeeTableRecords([$entry])
        ->assertCanNotSeeTableRecords([$other])
        ->callTableAction('delete', $entry);

    expect(BannedEmail::isBanned('trouble@example.com'))->toBeFalse();
});

it('shows moderators how many of an inviter\'s invitees were banned', function () {
    $moderator = User::factory()->create()->assignRole('moderator');
    $this->member->close($this->administrator, 'Abuse');
    $other = User::factory()->create();
    Invitation::factory()->create(['user_id' => $this->inviter->id, 'joined_id' => $other->id]);
    $flag = Act::factory()->create(['user_id' => $other->id])->flag(User::factory()->create());

    Livewire::actingAs($moderator)
        ->test(ViewFlag::class, ['record' => $flag->id])
        ->assertSee("{$this->inviter->name} (1 of their invitees banned)");
});

it('lets moderators stop and restore a member\'s invitations', function () {
    $invitation = Invitation::factory()->create(['user_id' => $this->member->id]);

    Livewire::actingAs($this->administrator)
        ->test(EditUser::class, ['record' => $this->member->id])
        ->callAction('revokeInvites');

    expect($this->member->fresh()->can('create', Invitation::class))->toBeFalse();

    auth()->logout();
    register('friend@example.com')->assertSessionHasNoErrors();
    auth()->logout();
    $this->post(route('register.store'), [
        'name' => 'Friend', 'email' => 'second@example.com', 'password' => 'password',
        'password_confirmation' => 'password', 'terms' => true, 'code' => $invitation->code,
    ])->assertSessionHasErrors('code');

    Livewire::actingAs($this->administrator)
        ->test(EditUser::class, ['record' => $this->member->id])
        ->callAction('restoreInvites');

    expect($this->member->fresh()->can('create', Invitation::class))->toBeTrue();
});
