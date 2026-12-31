<?php
namespace App\Services\PvE;

use App\Models\Player;
use App\Models\Room;
use App\Models\Profile;
use App\Services\PvE\PvECheckResultService;
use Illuminate\Support\Facades\DB;
use App\Enums\RoomStatus;
use App\Enums\CellType;

use DomainException;

class PvEBotService
{
    private PvECheckResultService $pveCheckResultService;

    private const MAX_MOVE_STEP = 1;

    public function __construct(PvECheckResultService $pveCheckResultService)
    {
        $this->pveCheckResultService = $pveCheckResultService;
    }

    public function move(Room $room): array
    {
        $answer = null;

        $bot = $room->players->where('player_order', 2)->first();
        $step = $this->getStep($room->maze, $bot);
        $new_x = $step[1];
        $new_y = $step[0];

        DB::transaction (function() use ($room, $new_x, $new_y, &$answer) {

        $player = $room->players->where('player_order', 1)->first();

        if($room->status != RoomStatus::Active->value)
            {
                throw new DomainException('Game is not active', 409);
            }

        if ($bot == null)
            {
                throw new DomainException('Not bot', 409);
            }

        if ($bot->player_order != $room->current_turn)
            {
                throw new DomainException('Its not your move now', 409); 
            }

        if ($player == null)
            {
                throw new DomainException('Not other player', 409);
            }

        $bot->x = $new_x;
        $bot->y = $new_y;
        
        $bot->save();

        $check = $this->pveCheckResultService->checkResultMove($player, $bot, $room, $player->profile);
        if($check != null)
            {
                $answer = $check;
            }
            else
                {
                    $this->changeOfTurn($bot, $room);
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


    private function getStep(Room $room, Player $bot): array
    {
        return $this->RandomStep($room, $bot->x, $bot->y);
    }

    private function randomStep(array $maze, int $now_x, int $now_y): array
    {
        //временная реализация без BFS, случайный ход в любую сторону ортогонально :)
        $signs = ['+', '-'];

        do  {
                $step_x = mt_rand(0,self::MAX_MOVE_STEP);
                $step_y = mt_rand(0,self::MAX_MOVE_STEP);
            } while($step_x + $step_y != self::MAX_MOVE_STEP);

        do {
        $step_x_sign = $signs[mt_rand(0,1)];
        $step_y_sign = $signs[mt_rand(0,1)];

        if($step_x_sign == '+') $new_x = $now_x + $step_x;
        else $new_x = $now_x - $step_x;

        if($step_y_sign == '+') $new_y = $now_y + $step_y;
        else $new_y = $now_y - $step_y;} while($new_x < 0 || $new_y < 0 
        || $new_y >= count($maze) || $new_x >= count($maze));

        if($maze[$new_y][$new_x] == CellType::Entry->value || $maze[$new_y][$new_x] == CellType::Wall->value 
        || abs($now_x - $new_x) + abs($now_y - $new_y) != self::MAX_MOVE_STEP)
            {
                 return $this->randomStep($maze, $now_x, $now_y);
            }
        else return [$new_y, $new_x];
    }
}