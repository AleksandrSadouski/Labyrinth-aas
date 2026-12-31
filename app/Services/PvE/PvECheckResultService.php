<?php
namespace App\Services\PvE;

use App\Models\Player;
use App\Models\Room;
use App\Models\Profile;
use App\Services\PvE\PvEUpdateStatsService;
use App\Enums\RoomStatus;
use App\Enums\CellType;

class PvECheckResultService
{
    private PvEUpdateStatsService $pveUpdateStatsService;

    public function __construct(PvEUpdateStatsService $pveUpdateStatsService)
    {
        $this->pveUpdateStatsService = $pveUpdateStatsService;
    }

    public function checkResultMove(Player $player, Player $bot, Room $room, Profile $profilePlayer): array
    {
        if($room->maze[$player->y][$player->x] == CellType::Exit->value && $room->current_turn == 1)
            {
                $room->status = RoomStatus::First_finished->value;
                $room->save();
                return null;
            }
        
        elseif ($room->maze[$bot->y][$bot->x] != CellType::Exit->value
        && $room->status == RoomStatus::First_finished->value && $room->current_turn == 2)
            {
                $this->pveUpdateStatsService->updateStats('win', $player, $room, $profilePlayer);

                return $answer = ['message' => 'You win!',
                'room' => $room];
            }

        elseif ($room->maze[$bot->y][$bot->x] == CellType::Exit->value 
        && $room->status == RoomStatus::First_finished->value && $room->current_turn == 2)
            {
                $this->pveUpdateStatsService->updateStats('draw', $player, $room, $profilePlayer);

                return $answer = ['message' => 'Draw',
                'room' => $room];
            }
        elseif($room->maze[$bot->y][$bot->x] == CellType::Exit->value 
        && $room->status != RoomStatus::First_finished->value && $room->current_turn == 2)
            {
                $this->pveUpdateStatsService->updateStats('lose', $player, $room, $profilePlayer);
                
                return $answer = ['message' => 'You lose!',
                'room' => $room];
            }
            else return $answer = null;
    }

    public function checkResultExit(Player $player, Room $room, Profile $profilePlayer): void
    {
        if($room->status == RoomStatus::Active->value || 
        $room->status == RoomStatus::First_finished->value)
            {
                $this->pveUpdateStatsService->updateStats('lose', $player, $room, $profilePlayer);
            }
    }
}