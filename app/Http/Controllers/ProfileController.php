<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Profile;
use App\Models\Player;
use App\Models\Room;
use App\Services\Menu\ProfileService;
use App\Http\Requests\RenameRequest;
use App\Http\Requests\DeleteRequest;
use App\Http\Requests\StatsOtherRequest;
use App\Http\Requests\PasswordRequest;
use App\Http\Resources\ProfileResource;

class ProfileController extends Controller
{
    private ProfileService $profileService;

    public function __construct(
        ProfileService $profileService
        ) {
        $this->profileService = $profileService;
    }

    public function exitProfile(Request $request)
    {
        $this->profileService->exit($request->user());
        return response()->json(['status' => 'success',
        'message' => 'Player log out'], 200);
    }

    public function deleteProfile(DeleteRequest $request)
    {
        $this->profileService->delete($request->user(), $request->input('password'));
        return response()->json(['status' => 'success',
        'message' => 'Profile successfully deleted'], 200);  
    }

    public function showStatsProfile(Request $request)
    {
        return response()->json(['status' => 'success',
        'message' => 'Show stats',
        'data' => new ProfileResource($request->user())], 200);
    }

    public function showStatsOtherProfile(StatsOtherRequest $request)
    {
        $profile = $this->profileService->showProfile($request->query('profile_name'));
        return response()->json(['status' => 'success',
        'message' => 'Show stats',
        'data' => new ProfileResource($profile)], 200);
    }

    public function renameProfile(RenameRequest $request)
    {
        $profile = $this->profileService->rename($request->user(), $request->input('new_name'));
        return response()->json(['status' => 'success',
        'message' => 'Profile renamed',
        'data' => new ProfileResource($profile)], 200);
    }

    public function changePassword(PasswordRequest $request)
    {
        $this->profileService->changePassword($request->user(), $request->input('old_password'), $request->input('new_password'));
        return response()->json(['status' => 'success',
        'message' => 'Password changed'], 200);
    }

    public function resetProfile(DeleteRequest $request)
    {
        $profile = $this->profileService->reset($request->user(), $request->input('password'));
        return response()->json(['status' => 'success',
        'message' => 'Profile reseted',
        'data' => new ProfileResource($profile)], 200);
    }
}