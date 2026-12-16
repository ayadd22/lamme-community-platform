<?php

namespace Modules\Registrations\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegistrationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_id' => $this->event_id,
            'user_id' => $this->user_id,
            'status' => $this->status?->value,
            'waitlist_position' => $this->waitlist_position,
            'checked_in_at' => $this->checked_in_at?->toISOString(),

            'event' => $this->whenLoaded('event', fn() => [
                'id' => $this->event->id,
                'title' => $this->event->title,
            ]),

            'user' => $this->whenLoaded('user', fn() => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
