<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Http\Resources\BookResource;

class BookController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return BookResource::collection(Book::all());
    }

    /**
     * Display the specified resource.
     */
    public function show(Book $book)
    {
        BookResource::withoutWrapping();
        return new BookResource($book->loadMissing('reviews'));
    }

}
