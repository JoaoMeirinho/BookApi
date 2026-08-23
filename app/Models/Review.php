<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Review extends Model
{
    use HasFactory;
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
