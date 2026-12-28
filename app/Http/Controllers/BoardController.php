<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Profile;
use App\Models\Player;
use App\Models\Room;
use App\Services\Menu\LeaderboardService;
use App\Services\Room\CodeboardService;
use App\Http\Requests\LeaderboardRequest;
use App\Http\Resources\LeaderboardResource;
use App\Http\Resources\CodeboardResource;

class BoardController extends Controller
{
    private LeaderboardService $leaderboardService;
    private CodeboardService $codeboardService;

    public function __construct(
        LeaderboardService $leaderboardService, 
        CodeboardService $codeboardService
        ) {
        $this->leaderboardService = $leaderboardService;
        $this->codeboardService = $codeboardService;
    }

    public function showLeaderboard(LeaderboardRequest $request)
    {
        $leaderboard = $this->leaderboardService->getLeaderboard($request->query('type_top'));
        return response()->json(['status' => 'success',
        'message' => 'Show Leaderboard',
        'data' => LeaderboardResource::collection($leaderboard)], 200);
    }

    public function showCodeboard(Request $request)
    {
        $codeboard = $this->codeboardService->getCodeboard();
        return response()->json(['status' => 'success',
        'message' => 'Show codeboard',
        'data' => CodeboardResource::collection($codeboard)], 200);
    }
}