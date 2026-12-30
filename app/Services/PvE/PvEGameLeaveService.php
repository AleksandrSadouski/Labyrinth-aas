<?php
namespace App\Services\PvE;

use Illuminate\Http\Request;
use App\Models\Profile;
use App\Models\Player;
use App\Models\Room;
use App\Services\PvE\PvECheckResultService;
use App\Enums\RoomStatus;

use DomainException;

class PvEGameLeaveService
{
    private PvECheckResultService $pveCheckResultService;

    public function __construct(PvECheckResultService $pveCheckResultService)
    {
        $this->pveCheckResultService = $pveCheckResultService;
    }

    public function exit(Profile $profile, Room $room)
    {    
        if (!$profile->player)
            { 
                throw new DomainException('Player not in room', 409); 
            }

        $this->pveCheckResultService->checkResultExit($profile->player, $room, $profile);

        $room->delete();
    }
}