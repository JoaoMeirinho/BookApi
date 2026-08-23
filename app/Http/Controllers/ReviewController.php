<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Http\Requests\UpdateReviewRequest;
use App\Http\Resources\ListReviewsResource;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function ListReviewsByUserId(User $user)
    {
        $reviews = $user->reviews()->with(['book', 'user'])->get();
        return ListReviewsResource::collection($reviews);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(StoreReviewRequest $request)
    {
        $validated = $request->validated();
        $isInLibrary = auth()->user()->books()->where('books.google_book_id', $validated['google_book_id'])->exists();
        if (!$isInLibrary) {
            return response()->noContent(403);
        }
        $validated['user_id'] = auth()->id();
        $review = Review::create($validated);
        return response()->json($review);
    }

    public function update(UpdateReviewRequest $request, Review $review)
    {
        $validated = $request->validated();
        if($review->user_id != auth()->id()) {
            return response()->noContent(403);
        }
        $validated['rating'] = round($validated['rating'], 1);
        $review->update($validated);
        return response()->json($review);
    }

    public function destroy(Review $review)
    {
        if(!auth()->user()->reviews()->where('id', $review->id)->exists()) {
            return response()->noContent(403);
        }
        $review->delete();
        return response()->noContent(204);
    }
}
