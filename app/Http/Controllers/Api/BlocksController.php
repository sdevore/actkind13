<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\User as UserResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

#[Group('Block')]
class BlocksController extends Controller
{
    /**
     * The members you have blocked.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return UserResource::collection($request->user()->blockedMembers()->orderBy('name')->get());
    }

    /**
     * Block a member.
     *
     * Their acts and comments disappear for you, and they can no longer comment on or appreciate your acts. Returns
     * 201 for a new block and 200 if you had already blocked them.
     */
    public function store(Request $request, User $user): JsonResponse
    {
        Gate::authorize('block', $user);

        if ($request->user()->block($user)) {
            return response()->json(['is_blocked' => true], 201);
        }

        return response()->json(['is_blocked' => true], 200);
    }

    /**
     * Unblock a member.
     */
    public function destroy(Request $request, User $user): Response
    {
        $request->user()->unblock($user);

        return response()->noContent();
    }
}
