<?php

use App\Models\Act;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->viewer = User::factory()->create();
    $this->author = User::factory()->create();
    $this->act = Act::factory()->create(['user_id' => $this->author->id]);
    $this->act->comment($this->author, 'From the author');
    $this->act->comment($this->viewer, 'From the viewer');
    $this->act->appreciate(User::factory()->create());
    $this->token = $this->viewer->createToken('phone')->plainTextToken;
});

it('never shares another member\'s email address', function (string $route, bool $needsAct) {
    $body = $this->withToken($this->token)
        ->getJson(route($route, $needsAct ? [$this->act] : []))
        ->assertOk()
        ->assertJsonFragment(['name' => $this->author->name])
        ->getContent();

    User::query()
        ->whereKeyNot($this->viewer->id)
        ->pluck('email')
        ->each(fn (string $email) => expect($body)->not->toContain($email));
})->with([
    'member feed' => ['api.private.acts.index', false],
    'act detail' => ['api.private.acts.show', true],
    'public feed with a token' => ['api.guest.acts.index', false],
]);

it('still gives members their own address', function () {
    $this->withToken($this->token)
        ->getJson(route('api.private.acts.show', $this->act))
        ->assertJsonFragment(['email' => $this->viewer->email]);
});
