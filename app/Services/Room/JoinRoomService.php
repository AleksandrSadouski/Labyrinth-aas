<?php
namespace App\Services\Room;

use App\Models\Profile;
use App\Models\Player;
use App\Models\Room;
use Illuminate\Support\Facades\DB;
use App\Services\Room\CreateRoomService;
use App\Enums\RoomStatus;
use App\Enums\RoomType;
use App\Enums\CellType;

use DomainException;

class JoinRoomService
{
    private CreateRoomService $createRoomService;

    public function __construct(CreateRoomService $createRoomService)
    {
        $this->createRoomService = $createRoomService;
    }

    public function join(Profile $profile, string $room_type, ?string $code = null): Room
    {
        if ($profile->player != null && $profile->player->room_id != null)
            {
                throw new DomainException('Player in other room', 409);
            }

        $room = $this->selectRoomType($profile, $room_type, $code);

        if (!$room && $room_type == RoomType::PvPPublic->value)
            {
                return $this->createRoomService->create($profile, $room_type, 
                random_int(11, 101), random_int(0, 10)/10, random_int(0, 10)/10);
            }
        if (!$room && $room_type != RoomType::PvPPublic->value)
            {
                throw new DomainException('Room not found', 404);
            }
        if ($room->players->count() >= Room::MAX_PLAYERS)
            {
                throw new DomainException('Room is occupied', 409);
            }

        $room = $this->setupRoomAndPlayerforJoin($profile, $room);

        return $room;
    }

    private function selectRoomType(Profile $profile, string $room_type, ?string $code = null): Room
    {      
        if ($room_type == RoomType::PvPLocal->value)
            {
                $room = Room::with('players')->where('code', $code)
                ->where('room_type', RoomType::PvPLocal->value)
                ->where('status', RoomStatus::Waiting->value)->first();
            }
        elseif ($room_type == RoomType::PvPPublic->value && $code == null)
            {
                $room = Room::with('players')->where('room_type', RoomType::PvPPublic->value)
                ->where('status', RoomStatus::Waiting->value)
                ->inRandomOrder()->first();
            }
        return $room;
    }

    private function setupRoomAndPlayerforJoin(Profile $profile, Room $room): Room
    {
        DB::transaction(function () use ($profile, $room) {
        $player = new Player();
        $player->profile_id = $profile->id;
        $player->room_id = $room->id;
        $player->player_order = 2;
        $entry = $this->getEntry($room->maze);
        $player->x = $entry[1];
        $player->y = $entry[0];
        $player->save();

        $room->status = RoomStatus::Active->value;
        $room->is_on_codeboard = false;
        $room->save();
        $room->load('players');
        });

        return $room;
    }

    private function getEntry(array $maze): array
    {
        foreach($maze as $y => $row)
            foreach($row as $x => $cell)
                if($cell == CellType::Entry->value)
                    return [$y, $x];
        
        throw new DomainException('Entry not found in maze', 500);
    }
}