<?php

namespace App\Locators;

use App\Enums\RoomType;
use App\Models\Profile;
use App\Models\Room;
use App\Services\PvP\PvPMoveService;
use App\Services\PvP\PvPGameLeaveService;
use App\Services\PvE\PvEMoveService;
use App\Services\PvE\PvEGameLeaveService;
use App\Services\SP\SPMoveService;
use App\Services\SP\SPGameLeaveService;
use App\Services\Room\CodeboardService;

use DomainException;

class GameLocator
{
    private PvPMoveService $pvpMoveService;
    private SPMoveService $spMoveService;
    private PvPGameLeaveService $pvpGameLeaveService;
    private SPGameLeaveService $spGameLeaveService;
    private CodeboardService $codeboardService;
    private PvEMoveService $pveMoveService;
    private PvEGameLeaveService $pveGameLeaveService;

    public function __construct(
        PvPMoveService $pvpMoveService,
        SPMoveService $spMoveService,
        PvPGameLeaveService $pvpGameLeaveService,
        SPGameLeaveService $spGameLeaveService,
        CodeboardService $codeboardService,
        PvEMoveService $pveMoveService,
        PvEGameLeaveService $pveGameLeaveService
    ) {
        $this->pvpMoveService = $pvpMoveService;
        $this->spMoveService = $spMoveService;
        $this->pvpGameLeaveService = $pvpGameLeaveService;
        $this->spGameLeaveService = $spGameLeaveService;
        $this->codeboardService = $codeboardService;
        $this->pveMoveService = $pveMoveService;
        $this->pveGameLeaveService = $pveGameLeaveService;
    }

    public function move(Profile $profile, string $code, int $new_x, int $new_y): array
    {
        $room = $this->detRoom($code);

        switch($room->room_type)
        {
            case RoomType::PvPLocal->value:
            case RoomType::PvPPublic->value:
                return $this->pvpMoveService->move($profile, $room, $new_x, $new_y);
            case RoomType::SP->value:
                return $this->spMoveService->move($profile, $room, $new_x, $new_y);
            case RoomType::PvE->value:
                return $this->pveMoveService->move($profile, $room, $new_x, $new_y);
        }
    }

    public function exit(Profile $profile, string $code)
    {
        $room = $this->detRoom($code);

        switch($room->room_type)
        {
            case RoomType::PvPLocal->value:
            case RoomType::PvPPublic->value:
                return $this->pvpGameLeaveService->exit($profile, $room);
            case RoomType::SP->value:
                return $this->spGameLeaveService->exit($room);
            case RoomType::PvE->value:
                return $this->pveGameLeaveService->exit($room);
        }
    }

    public function cancel(string $code): void
    {
        $room = $this->detRoom($code);

        switch($room->room_type)
        {
            case RoomType::PvPLocal->value:
            case RoomType::PvPPublic->value:
                $this->pvpGameLeaveService->cancel($room);
                return;
            case RoomType::SP->value:
                throw new DomainException('Impossible: SP cannot be cancelled', 409);
            case RoomType::PvE->value:
                throw new DomainException('Impossible: PvE cannot be cancelled', 409);
        }
    }

    public function toggleCodeboard(string $code)
    {
        $room = $this->detRoom($code);

        switch($room->room_type)
        {
            case RoomType::PvPLocal->value:
                return $this->codeboardService->toggleCodeboard($room);
            case RoomType::PvPPublic->value:
                throw new DomainException('Impossible: PvPPublic cannot be toggled', 409);
            case RoomType::SP->value:
                throw new DomainException('Impossible: SP cannot be toggled', 409);
            case RoomType::PvE->value:
                throw new DomainException('Impossible: PvE cannot be toggled', 409);
        }
    }

    private function detRoom(string $code): Room
    {
        $room = Room::with('players')->where('code', $code)->first();

        if(!$room)
            {
                throw new DomainException('Code wasnt transmitted', 404);
            }

        return $room;
    }
}