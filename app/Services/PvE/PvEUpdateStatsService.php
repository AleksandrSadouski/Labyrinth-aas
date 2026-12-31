<?php
namespace App\Services\PvE;

use App\Models\Player;
use App\Models\Room;
use App\Models\Profile;
use Illuminate\Support\Facades\DB;
use App\Enums\RoomStatus;

class PvEUpdateStatsService
{

    public function updateStats(string $key, Player $player, Room $room, Profile $profile): void
    {
        DB::transaction(function () use ($key, $player, $room, $profile) {
        switch($key)
        {
            case 'win':
                $this->updateRoom($key, $player, $room);
                $this->updateWinner($profile);
            break;
            case 'lose':
                $this->updateRoom($key, $player, $room);
                $this->updateLoser($profile);
            break;
            case 'draw':
                $this->updateRoom($key, $player, $room);
                $this->updateDrawer($profile);
            break;
            default:
            break;
        }

        $room->save();
        $profile->save();
        });
    }

    public function updateRoom(string $key, Player $player, Room $room): void
    {
        $room->status = RoomStatus::Finished->value;
        $room->current_turn = 0;

        if($key == 'draw')
        {$room->draw = true;}

    }

    public function updateWinner(Profile $profileWinner): void
    {
        $profileWinner->pve_game_total++;
        $profileWinner->pve_win_total++;
    }

    public function updateLoser(Profile $profileLoser): void
    {
        $profileLoser->pve_game_total++;
        $profileLoser->pve_lose_total++;
    }

    public function updateDrawer(Profile $profileDrawer): void
    {
        $profileDrawer->pve_game_total++;
        $profileDrawer->pve_draw_total++;
    }
}