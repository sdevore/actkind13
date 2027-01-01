<?php

namespace App\Http\Controllers\Api;

use App\Actions\DeleteAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\AccountDestroyRequest;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Response;

#[Group('User')]
class AccountController extends Controller
{
    /**
     * Delete your account.
     *
     * Send `keep_posts` as true to keep your acts, comments and appreciations without your name on them; otherwise
     * they are deleted. This cannot be undone, and every token stops working. Returns 403 for an account with a
     * moderation record, whose owner has to ask by email.
     */
    public function destroy(AccountDestroyRequest $request, DeleteAccount $deleteAccount): Response
    {
        $deleteAccount($request->user(), $request->boolean('keep_posts'));

        return response()->noContent();
    }
}
