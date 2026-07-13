<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = [
        'user_id',
        'google_book_id',
        'rating',
        'review_text',
    ];

    public function book()
    {
        return $this->belongsTo(Book::class, 'google_book_id', 'google_book_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
