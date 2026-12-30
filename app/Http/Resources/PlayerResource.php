<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\MessageResource;

class PlayerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['player_order' => $this->player_order,
        'x' => $this->x,
        'y' => $this->y,
        'finished' => $this->finished,
        'is_bot' => $this->is_bot,
        'messages' => MessageResource::collection($this->whenLoaded('messages'))];
    }
}
