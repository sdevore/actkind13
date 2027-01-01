<?php

namespace App\Http\Controllers\Api\Guest;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActIndexRequest;
use App\Http\Resources\Act as ActResource;
use App\Models\Act;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Act')]
class ActsController extends Controller
{
    /**
     * Public feed: counts only. A request carrying a valid Sanctum token also gets `user` and `appreciates`.
     */
    public function index(ActIndexRequest $request): AnonymousResourceCollection
    {
        $query = Act::query()
            ->visibleTo($request->user('sanctum'))
            ->withOwnReport($request->user('sanctum'))
            ->withEngagementCounts($request->user('sanctum'))
            ->newestFirst();

        if ($request->user('sanctum')) {
            $query->with(['user', 'appreciates']);
        }

        return ActResource::collection($request->paginate($query, defaultPerPage: 12));
    }

    public function show(Request $request, Act $act): ActResource
    {
        abort_unless($act->isViewableBy($request->user('sanctum')), 404);

        return ActResource::make($act->loadCount(Act::engagementCounts($request->user('sanctum')))->loadOwnReport($request->user('sanctum')));
    }
}
