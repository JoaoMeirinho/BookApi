<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListBookUserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'google_book_id' => $this->google_book_id,
            'linkImage' => $this->link_image,
            'title' => $this->title,
            'author' => $this->author,
            'isbn' => $this->isbn,
            'status' => $this->status,
            'reading_progress' => $this->reading_progress,
        ];
    }
}
