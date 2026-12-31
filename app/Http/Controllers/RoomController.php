<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Profile;
use App\Models\Player;
use App\Models\Room;
use App\Services\Room\CreateRoomService;
use App\Services\Room\JoinRoomService;
use App\Http\Requests\JoinRoomRequest;
use App\Http\Requests\CreateRoomRequest;
use App\Http\Resources\RoomResource;

class RoomController extends Controller
{
    private JoinRoomService $joinRoomService;
    private CreateRoomService $createRoomService;

    public function __construct(
        CreateRoomService $createRoomService, 
        JoinRoomService $joinRoomService, 
        ) {
        $this->createRoomService = $createRoomService;
        $this->joinRoomService = $joinRoomService;
    }

    public function createRoom(CreateRoomRequest $request)
    {
        $room = $this->createRoomService->create($request->user(), $request->input('room_type'), 
        $request->input('size'), $request->input('branch_weight'), $request->input('hallway_weight'));

        return response()->json(['status' => 'success',
        'message' => 'Successful creation room',
        'data' => new RoomResource($room)], 200);
    }

    public function joinRoom(JoinRoomRequest $request)
    {
        $room = $this->joinRoomService->join($request->user(), $request->input('room_type'), 
        $request->input('code'));
        return response()->json(['status' => 'success',
        'message' => 'Successful connection',
        'data' => new RoomResource($room)], 200);
    }
}