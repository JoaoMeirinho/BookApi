<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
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
            'title' => $this->title,
            'author' => $this->author,
            'description' => $this->description,
            'link_image' => $this->link_image,
            'publisher' => $this->publisher,
            'pages' => $this->pages,
            'published_year' => $this->published_year,
            'genre' => $this->genre,
            'isbn' => $this->isbn,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
