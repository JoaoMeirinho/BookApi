<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookUserRequest;
use App\Models\Book;
use App\Services\BookService;
use Illuminate\Http\Request;

class BookUserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = auth()->user();
        $books = $user->books;
        return response()->json($books);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBookUserRequest $request)
    {
        $validated = $request->validated();
        $book = Book::where('google_book_id', $validated['google_book_id'])->first();
        
        if (!$book) {
            $book = BookService::store($validated['google_book_id']);
            if (!$book) {
                return response()->noContent(404);
            }
        }
        
        $user = auth()->user();
        $user->books()->attach($book->google_book_id, ['status' => $validated['status']]);
        return response()->noContent(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        
    }

}
