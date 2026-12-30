<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\PlayerResource;
use App\Http\Resources\GameHistoryResource;

class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['name' => $this->name,
        'pvp_rating' => $this->pvp_rating,
        'sp_rating' => $this->sp_rating,
        'pvp_game_total' => $this->pvp_game_total,
        'pvp_win_total' => $this->pvp_win_total,
        'pvp_draw_total' => $this->pvp_draw_total,
        'pvp_lose_total' => $this->pvp_lose_total,
        'sp_game_completed' => $this->sp_game_completed,
        'pve_game_total' => $this->pve_game_total,
        'pve_win_total' => $this->pve_win_total,
        'pve_draw_total' => $this->pve_draw_total,
        'pve_lose_total' => $this->pve_lose_total,
        'player' => new PlayerResource($this->whenLoaded('player')),
        'game_history' => GameHistoryResource::collection($this->whenLoaded('gameHistories'))];
    }
}