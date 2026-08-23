<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\User;
use App\Http\Resources\ListCommentsResource;

class CommentController extends Controller
{

   public function listTopLevelCommentsByPostId(int $postId)
   {
        $comments = Comment::where('post_id', $postId)->where('parent_id', null)->get();
        return ListCommentsResource::collection($comments);
   }

    public function listCommentsByPostId(int $postId)
    {
        $comments = Comment::where('post_id', $postId)->with('user')->get();
        return ListCommentsResource::collection($comments);
    }

    public function create(StoreCommentRequest $request)
    {
        $validated = $request->validated();
        $validated['user_id'] = auth()->id();
        $comment = Comment::create($validated);
        return response()->json($comment);
    }

    // public function update(UpdateCommentRequest $request, Comment $comment)
    // {
    //     $validated = $request->validated();
    //     $comment->update($validated);
    //     return response()->json($comment);
    // }

    public function destroy(Comment $comment)
    {
        if(!auth()->user()->comments()->where('id', $comment->id)->exists()) {
            return response()->noContent(403);
        }
        $comment->delete();
        return response()->noContent(204);
    }
}
