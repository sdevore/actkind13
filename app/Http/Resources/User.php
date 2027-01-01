<?php

namespace App\Http\Resources;

use App\Models\User as UserModel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin UserModel */
class User extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * `email` is only included for the signed-in member: nobody else's address is shared.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // The guest routes have no auth middleware, so a token there is only seen by the sanctum guard.
        $viewer = $request->user() ?? $request->user('sanctum');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->when($viewer?->is($this->resource) === true, fn () => $this->email),
            'profile_photo_path' => $this->profile_photo_path,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
