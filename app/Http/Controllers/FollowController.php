<?php

namespace App\Http\Controllers;

use App\Http\Resources\ListFollowersResponse;
use App\Models\User;

class FollowController extends Controller
{
    public function follow(User $user)
    {
        $user->followers()->toggle(auth()->user()->id);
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