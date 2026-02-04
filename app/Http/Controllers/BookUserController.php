<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Http;
use App\Http\Requests\StoreBookUserRequest;

class BookUserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBookUserRequest $request)
    {
        $validated = $request->validated();
        $book = Book::where('google_book_id', $validated['google_book_id'])->first();
        if (!$book) {
            $requestBook = Http::get('https://www.googleapis.com/books/v1/volumes/' . $validated['google_book_id'], [
                'key' => config('services.google_books.api_key'),
            ]);
            $bookData = $requestBook->json();

            if (isset($bookData['error'])) {
                return response()->json(['message' => 'Book not found in Google Books API'], 404);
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

        }
        $user = auth()->user();
        $user->books()->attach($book->google_book_id, ['status' => $validated['status']]);
        return response()->noContent( 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

}
