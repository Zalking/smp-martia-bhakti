<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DiscussionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'title'     => $this->title,
            'body'      => $this->body,
            'is_pinned' => $this->is_pinned,
            'is_closed' => $this->is_closed,

            'user'           => $this->whenLoaded('user', fn () => [
                'id'   => $this->user->id,
                'name' => $this->user->name,
            ]),
            'messages'       => $this->whenLoaded('messages', fn () =>
                DiscussionMessageResource::collection($this->messages)
            ),
            'messages_count' => $this->when(
                isset($this->messages_count),
                $this->messages_count
            ),

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}