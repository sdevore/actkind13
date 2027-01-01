<?php

namespace App\Http\Controllers\Api;

use App\Actions\ReportContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReportStoreRequest;
use App\Models\Act;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Report')]
class ActReportsController extends Controller
{
    /**
     * Report an act.
     *
     * Returns 201 for a new report and 200 if you had already reported it. Returns 403 for your own act or while
     * you are suspended, and 429 after ten reports in an hour.
     */
    public function store(ReportStoreRequest $request, Act $act, ReportContent $reports): JsonResponse
    {
        abort_if($reports->hasReachedLimit($request->user()), 429, __('You have sent a lot of reports. Please try again later.'));

        if ($reports->report($request->user(), $act, $request->category(), $request->details())) {
            return response()->json(['has_reported' => true], 201);
        }

        return response()->json(['has_reported' => true], 200);
    }
}
