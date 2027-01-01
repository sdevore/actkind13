<?php

namespace App\Http\Resources;

use App\Http\Resources\User as UserResource;
use App\Models\Comment as CommentModel;
use Dedoc\Scramble\Attributes\SchemaVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CommentModel */
#[SchemaVariant(name: 'CommentResource', whenLoaded: [], default: true)]
#[SchemaVariant(name: 'CommentResourceWithUser', whenLoaded: ['user'])]
class Comment extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'act_id' => $this->act_id,
            'user' => UserResource::make($this->whenLoaded('user')),

            'body' => $this->body,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'hidden_reason' => $this->when($this->hidden_at !== null, fn () => $this->hidden_reason),
            'has_reported' => $this->whenHas('has_reported', fn ($value): bool => (bool) $value),
        ];
    }
}
