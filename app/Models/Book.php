<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    protected $fillable = [
        'google_book_id',
        'title',
        'description',
        'link_image',
        'publisher',
        'pages',
        'genre',
        'authors',
        'published_date',
        'isbn_10',
        'isbn_13',
    ];

    protected $casts = [
        'authors' => 'array',
        'published_date' => 'date',
    ];

    protected function reviews()
    {
        return $this->hasMany(Review::class);
    }

}
