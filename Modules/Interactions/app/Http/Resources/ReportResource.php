<?php

namespace Modules\Interactions\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reason' => $this->reason,
            'status' => $this->status?->value,

            'reporter' => [
                'id' => $this->reporter->id,
                'name' => $this->reporter->name,
            ],

            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
