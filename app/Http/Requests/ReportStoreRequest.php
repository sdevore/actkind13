<?php

namespace App\Http\Requests;

use App\Enums\FlagReason;
use App\Models\Act;
use App\Models\Comment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class ReportStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->reportable();

        abort_unless($item->isViewableBy($this->user()), 404);

        if ($item instanceof Comment) {
            abort_unless($item->act?->isViewableBy($this->user()) === true, 404);
        }

        Gate::authorize('flag', $item);

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|Enum|string>>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::enum(FlagReason::class)],
            'details' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function reportable(): Act|Comment
    {
        return $this->route('act') ?? $this->route('comment');
    }

    public function category(): FlagReason
    {
        return $this->enum('category', FlagReason::class);
    }

    public function details(): ?string
    {
        return $this->filled('details') ? $this->string('details')->toString() : null;
    }
}
