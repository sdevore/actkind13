<?php

namespace App\Concerns;

use App\Actions\ReportContent;
use App\Enums\FlagReason;
use App\Models\Act;
use App\Models\Comment;
use Filament\Notifications\Notification;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;

/**
 * The report form shared by the act and comment flag components.
 */
trait ReportsContent
{
    public string $category = '';

    public string $reason = '';

    public bool $showFlagForm = false;

    abstract protected function reportable(): Act|Comment;

    public function save(ReportContent $reports): void
    {
        $this->authorize('flag', $this->reportable());

        $this->validate([
            'category' => ['required', Rule::enum(FlagReason::class)],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        if ($reports->hasReachedLimit(auth()->user())) {
            $this->addError('category', __('You have sent a lot of reports. Please try again later.'));

            return;
        }

        $isNew = $reports->report(auth()->user(), $this->reportable(), FlagReason::from($this->category), $this->reason ?: null);

        $this->showFlagForm = false;
        unset($this->hasReported);

        if (! $isNew) {
            return;
        }

        Notification::make()->title(__('Thank you. Your report was received.'))->success()->send();
    }

    public function toggleFlagForm(): void
    {
        if ($this->hasReported) {
            $this->showFlagForm = false;

            Notification::make()
                ->title('You have already flagged this '.strtolower(class_basename($this->reportable())))
                ->warning()
                ->send();

            return;
        }

        $this->showFlagForm = ! $this->showFlagForm;
    }

    /**
     * Reporters stay confidential, so the site only ever tells members about their own report.
     */
    #[Computed]
    public function hasReported(): bool
    {
        return $this->reportable()->flags()->where('user_id', auth()->id())->exists();
    }
}
