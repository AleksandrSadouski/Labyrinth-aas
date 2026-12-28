<?php
namespace App\Services\SP;

use App\Models\Player;
use App\Models\Room;
use App\Models\Profile;
use App\Services\SP\SPUpdateStatsService;
use App\Enums\RoomStatus;
use App\Enums\CellType;

class SPCheckResultService
{
    private SPUpdateStatsService $spUpdateStatsService;

    public function __construct(SPUpdateStatsService $spUpdateStatsService)
    {
        $this->spUpdateStatsService = $spUpdateStatsService;
    }

    public function checkResultMove(Player $player, Room $room, Profile $profile): array
    {
        if($room->maze[$player->y][$player->x] == CellType::Exit->value)
            {
                $this->spUpdateStatsService->updateStats($room, $profile);

                return $answer = ['message' => 'You win!',
                'room' => $room];
            }
            
            else return $answer = null;
    }
}