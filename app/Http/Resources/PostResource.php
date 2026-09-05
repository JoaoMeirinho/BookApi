<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $currentUser = $request->user('sanctum') ?? auth('sanctum')->user();
        $currentUserId = $currentUser?->id;

        $progressPercentage = null;
        if ($this->progress_page && $this->book && $this->book->pages > 0) {
            $progressPercentage = round(($this->progress_page / $this->book->pages) * 100, 1);
        }

        $isLiked = false;
        if ($currentUserId) {
            if ($this->relationLoaded('likes')) {
                $isLiked = $this->likes->contains('user_id', $currentUserId);
            } else {
                $isLiked = $this->likes()->where('user_id', $currentUserId)->exists();
            }
        }

        $isOwner = $currentUserId ? ($this->user_id === $currentUserId) : false;

        return [
            'id' => $this->id,
            'content' => $this->content,
            'spoiler' => (bool) $this->spoiler,
            'progress_page' => $this->progress_page,
            'progress_percentage' => $progressPercentage,
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ],
            'book' => $this->book ? [
                'google_book_id' => $this->book->google_book_id,
                'title' => $this->book->title,
                'author' => $this->book->author,
                'description' => $this->book->description,
                'link_image' => $this->book->link_image,
                'publisher' => $this->book->publisher,
                'pages' => $this->book->pages,
                'published_year' => $this->book->published_year,
                'genre' => $this->book->genre,
            ] : null,
            'likes_count' => (int) ($this->likes_count ?? $this->likes()->count()),
            'comments_count' => (int) ($this->comments_count ?? $this->comments()->count()),
            'is_liked' => $isLiked,
            'is_owner' => $isOwner,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
