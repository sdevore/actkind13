<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActIndexRequest;
use App\Models\Act;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActsController extends Controller
{
    public function index(ActIndexRequest $request): View
    {
        $query = Act::query()
            ->visibleTo($request->user())
            ->withEngagementCounts($request->user())
            ->newestFirst();

        if ($request->user()) {
            $query->with(['user', 'appreciates']);
        }

        $acts = $request->paginate($query, defaultPerPage: 20);

        return view('acts.index', compact('acts'));
    }

    public function mine(ActIndexRequest $request): View
    {
        $query = $request->user()
            ->acts()
            ->with(['user', 'appreciates'])
            ->withEngagementCounts($request->user())
            ->newestFirst();

        $acts = $request->paginate($query, defaultPerPage: 20);

        return view('acts.mine', compact('acts'));
    }

    public function show(Request $request, Act $act): View
    {
        abort_unless($act->isViewableBy($request->user()), 404);

        return view('acts.show', compact('act'));
    }
}
