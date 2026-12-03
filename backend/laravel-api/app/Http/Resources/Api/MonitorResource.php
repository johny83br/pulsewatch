<?php

declare(strict_types=1);

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MonitorResource extends JsonResource
{
    /**
     * Transform the monitor into a safe, consistent API representation.
     *
     * Request headers and request_body are intentionally excluded because
     * they may contain credentials, tokens, or other sensitive information.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'group_id' => $this->group_id,
            'name' => $this->name,
            'description' => $this->description,
            'url' => $this->url,
            'method' => $this->method,
            'expected_status_codes' => $this->expected_status_codes,
            'status' => $this->status?->value ?? $this->status,
            'current_state' => $this->current_state?->value ?? $this->current_state,
            'interval_seconds' => $this->interval_seconds,
            'timeout_ms' => $this->timeout_ms,
            'next_check_at' => $this->next_check_at?->toISOString(),
            'last_check_at' => $this->last_check_at?->toISOString(),
            'consecutive_failures' => $this->consecutive_failures,
            'consecutive_successes' => $this->consecutive_successes,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'group' => $this->whenLoaded('group', fn () => $this->group ? [
                'id' => $this->group->id,
                'name' => $this->group->name,
            ] : null),
        ];
    }
}
