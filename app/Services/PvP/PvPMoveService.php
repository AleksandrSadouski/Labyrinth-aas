<?php
namespace App\Services\PvP;

use App\Models\Player;
use App\Models\Room;
use App\Models\Profile;
use App\Services\PvP\PvPCheckResultService;
use Illuminate\Support\Facades\DB;
use App\Enums\RoomStatus;

use DomainException;

class PvPMoveService
{
    private PvPCheckResultService $pvpCheckResultService;

    private const MAX_MOVE_STEP = 1;

    public function __construct(PvPCheckResultService $pvpCheckResultService)
    {
        $this->pvpCheckResultService = $pvpCheckResultService;
    }

    public function move(Profile $profile, Room $room, int $new_x, int $new_y): array
    {
        $answer = null;

        DB::transaction (function() use ($profile, $room, $new_x, $new_y, &$answer) {
        $player = $profile->player;
        $otherPlayer = $room->players->where('id', '!=', $player->id)->first();

        if($room->status != RoomStatus::Active)
            {
                throw new DomainException('Game is not active', 409);
            }

        if ($player->player_order != $room->current_turn)
            {
                throw new DomainException('Its not your move now', 409); 
            }

        if ($otherPlayer == null)
            {
                throw new DomainException('Not other player', 409);
            }
        
        if ($room->maze[$new_y][$new_x] != 0)
            {
                throw new DomainException('Theres a wall there', 409); 
            }

        if (abs($player->x - $new_x) > self::MAX_MOVE_STEP || abs($player->y - $new_y) > self::MAX_MOVE_STEP)
            {
                throw new DomainException('Incorrect: you can only move one cell', 409); 
            }

        $player->x = $new_x;
        $player->y = $new_y;
        
        $player->save();

        $check = $this->pvpCheckResultService->checkResultMove($player, $otherPlayer, $room, $profile);
        if($check != null)
            {
                $answer = $check;
            }
            else
                {
                    $this->changeOfTurn($player, $room);
                    $room->save();
                    $answer = ['message' => 'Move made',
                    'room' => $room];
                }
        });

        return $answer;
    }

    private function changeOfTurn(Player $player, Room $room): void
    {
        if($player->player_order == 1)
            {
                $room->current_turn = 2;
            }
            else
                {
                    $room->turn_total++;
                    $room->current_turn = 1;
                }
    }
}