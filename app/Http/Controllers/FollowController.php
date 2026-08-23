<?php

namespace App\Http\Controllers;

use App\Http\Resources\ListFollowersResponse;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class FollowController extends Controller
{
    public function follow(User $user)
    {
        $userId = Auth::id();

        if ($user->id === $userId) {
            return response()->json([
                'message' => 'Você não pode seguir a si mesmo.',
            ], 422);
        }

        $user->followers()->toggle($userId);
        return response()->noContent(204);
    }

    public function listFollowers(User $user)
    {
        $followers = $user->followers()->get();
        return ListFollowersResponse::collection($followers);
    }

    public function listFollowing(User $user)
    {
        $following = $user->following()->get();
        return ListFollowersResponse::collection($following);
    }
}