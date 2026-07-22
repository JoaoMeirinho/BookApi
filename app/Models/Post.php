<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = [
        'user_id',
        'google_book_id',
        'spoiler',
        'progress_page',
        'content',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function book()
    {
        return $this->belongsTo(Book::class, 'google_book_id');
    }

    public function likes()
    {
        return $this->hasMany(Like::class);
    }
}
