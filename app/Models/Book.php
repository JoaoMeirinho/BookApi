<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Book extends Model
{
    use HasFactory;

    protected $primaryKey = 'google_book_id';
    public $incrementing = false;
    protected $keyType = 'string';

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

    public function reviews()
    {
        return $this->hasMany(Review::class, 'google_book_id', 'google_book_id');
    }

    public function posts()
    {
        return $this->hasMany(Post::class, 'google_book_id', 'google_book_id');
    }

    public function getAuthorAttribute()
    {
        return is_array($this->authors) ? implode(', ', $this->authors) : $this->authors;
    }

    public function getPublishedYearAttribute()
    {
        return $this->published_date ? $this->published_date->format('Y') : null;
    }
}
