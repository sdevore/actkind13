<?php

namespace App\Actions;

use App\Enums\FlagReason;
use App\Models\Act;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Reporting from the website and the API, which share one hourly limit per member.
 */
class ReportContent
{
    private const int REPORTS_PER_HOUR = 10;

    public function hasReachedLimit(User $reporter): bool
    {
        return RateLimiter::tooManyAttempts($this->limitKey($reporter), self::REPORTS_PER_HOUR);
    }

    /**
     * @return bool false when the member had already reported the item, which does not count towards the limit
     */
    public function report(User $reporter, Act|Comment $item, FlagReason $category, ?string $details = null): bool
    {
        if ($item->flag($reporter, $details, $category) === false) {
            return false;
        }

        RateLimiter::hit($this->limitKey($reporter), 3600);

        return true;
    }

    private function limitKey(User $reporter): string
    {
        return 'report-content:'.$reporter->id;
    }
}
