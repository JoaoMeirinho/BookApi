<?php

namespace App\Http\Controllers;

use App\Services\BookService;
use App\Models\Book;
use App\Http\Resources\BookResource;

class BookController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //adicionar paginação
        $books = Book::paginate(15);
        return BookResource::collection($books);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $book = Book::where('google_book_id', $id)->first();
        if (!$book) {
            $book = BookService::store($id);
            if (!$book) {
                return response()->noContent(404);
            }
        }
        BookResource::withoutWrapping();
        return new BookResource($book->loadMissing('reviews'));
    }

}
