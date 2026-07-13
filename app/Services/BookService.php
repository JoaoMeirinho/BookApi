<?php

namespace App\Services;

use App\Models\Book;
use Illuminate\Support\Facades\Http;

class BookService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {   
    }

    public static function store($bookId):Book|bool{
        $requestBook = Http::get('https://www.googleapis.com/books/v1/volumes/' . $bookId, [
                'key' => config('services.google_books.api_key'),
            ]);
            $bookData = $requestBook->json();

            if (isset($bookData['error'])) {
                return false; // Book not found or API error
            }

            $book = Book::create([
                'google_book_id' => $bookData['id'],
                'title' => $bookData['volumeInfo']['title'] ?? 'No Title',
                'description' => $bookData['volumeInfo']['description'] ?? null,
                'link_image' => $bookData['volumeInfo']['imageLinks']['thumbnail'] ?? null,
                'publisher' => $bookData['volumeInfo']['publisher'] ?? null,
                'pages' => $bookData['volumeInfo']['pageCount'] ?? null,
                'genre' => $bookData['volumeInfo']['categories'][0] ?? null,
                'authors' => $bookData['volumeInfo']['authors'] ?? null,
                'published_date' => $bookData['volumeInfo']['publishedDate'] ?? null,
                'isbn_10' => $bookData['volumeInfo']['industryIdentifiers'][0]['identifier'] ?? null,
                'isbn_13' => $bookData['volumeInfo']['industryIdentifiers'][1]['identifier'] ?? null,
            ]);

        return $book;
    }
}
