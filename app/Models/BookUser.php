<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BookUser extends Model
{
    use HasFactory;

    protected $table = 'book_user';
    public $incrementing = false;
    public $timestamps = true;
    
    protected $fillable = [
        'user_id',
        'google_book_id',
        'status',
        'reading_progress'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function book()
    {
        return $this->belongsTo(Book::class, 'google_book_id', 'google_book_id');
    }
}
