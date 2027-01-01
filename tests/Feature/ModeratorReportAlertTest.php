<?php

use App\Models\Act;
use App\Models\Comment;
use App\Models\User;
use App\Notifications\ReportReceived;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
});

it('alerts every moderator and above to the first report on an item', function (string $model) {
    $staff = collect(['moderator', 'administrator', 'super-admin'])
        ->map(fn (string $role) => User::factory()->create()->assignRole($role));
    $member = User::factory()->create();
    $item = $model::factory()->create();

    $item->flag($member, 'Not kind');

    Notification::assertSentTo($staff, ReportReceived::class);
    Notification::assertNotSentTo([$member, $item->user], ReportReceived::class);
})->with([Act::class, Comment::class]);

it('does not alert again for later reports on the same item', function () {
    $moderator = User::factory()->create()->assignRole('moderator');
    $act = Act::factory()->create();

    $act->flag(User::factory()->create());
    $act->flag(User::factory()->create());

    Notification::assertSentToTimes($moderator, ReportReceived::class, 1);
});

it('alerts nobody when a moderator or above makes the report', function (string $role) {
    User::factory()->create()->assignRole('moderator');

    Act::factory()->create()->flag(User::factory()->create()->assignRole($role));

    Notification::assertNothingSent();
})->with(['moderator', 'administrator', 'super-admin']);

it('only alerts the configured role and above', function () {
    config(['moderation.alert_minimum_role' => 'administrator']);
    $moderator = User::factory()->create()->assignRole('moderator');
    $administrator = User::factory()->create()->assignRole('administrator');

    Act::factory()->create()->flag(User::factory()->create());

    Notification::assertSentTo($administrator, ReportReceived::class);
    Notification::assertNotSentTo($moderator, ReportReceived::class);
});

it('still alerts moderators when the configured role does not exist', function () {
    config(['moderation.alert_minimum_role' => 'admin']);
    $moderator = User::factory()->create()->assignRole('moderator');

    Act::factory()->create()->flag(User::factory()->create());

    Notification::assertSentTo($moderator, ReportReceived::class);
});

it('links moderators to the report without quoting it or naming anyone', function () {
    $moderator = User::factory()->create()->assignRole('moderator');
    $reporter = User::factory()->create(['name' => 'Rosalind Reporter']);
    $act = Act::factory()->create(['title' => 'Private title']);

    $flag = $act->flag($reporter, 'Secret details');

    $mail = (new ReportReceived($flag))->toMail($moderator);
    $body = (string) $mail->render();

    expect($mail->actionUrl)->toEndWith("/admin/flags/{$flag->id}")
        ->and($body)->toContain('Something else')
        ->not->toContain('Rosalind Reporter', 'Secret details', 'Private title', $act->user->name);
});
