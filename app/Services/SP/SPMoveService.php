<?php
namespace App\Services\SP;

use App\Models\Player;
use App\Models\Room;
use App\Models\Profile;
use App\Services\SP\SPCheckResultService;
use Illuminate\Support\Facades\DB;
use App\Enums\RoomStatus;
use App\Enums\CellType;

use DomainException;

class SPMoveService
{
    private SPCheckResultService $spCheckResultService;

    private const MAX_MOVE_STEP = 1;

    public function __construct(SPCheckResultService $spCheckResultService)
    {
        $this->spCheckResultService = $spCheckResultService;
    }

    public function move(Profile $profile, Room $room, int $new_x, int $new_y): array
    {
        $answer = null;

        DB::transaction( function() use ($profile, $room, $new_x, $new_y, &$answer){
        $player = $profile->player;

        if($room->status != RoomStatus::Active->value)
            {
                throw new DomainException('Game is not active', 409);
            }
        
        if ($room->maze[$new_y][$new_x] == CellType::Entry->value)
            {
                throw new DomainException('Theres a entry there', 409); 
            }
        
        if ($room->maze[$new_y][$new_x] == CellType::Wall->value)
            {
                throw new DomainException('Theres a wall there', 409); 
            }

        if (abs($player->x - $new_x) + abs($player->y - $new_y) != self::MAX_MOVE_STEP)
            {
                throw new DomainException('Incorrect: you can only move one cell orthogonally', 409); 
            }

        $player->x = $new_x;
        $player->y = $new_y;
        
        $player->save();

        $check = $this->spCheckResultService->checkResultMove($player, $room, $profile);
        if($check != null)
            {
                $answer = $check;
            }
            else
                {
                    $this->changeOfTurn($room);  
                    $room->save();
                    $answer = ['message' => 'Move made',
                    'room' => $room];
                }
        });
        
        return $answer;
    }

    private function changeOfTurn(Room $room): void
    {
        $room->turn_total++;
    }
}