<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Book;
use App\Models\Post;
use App\Services\BookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class PostController extends Controller
{
    /**
     * List posts (feed global / explore) with optional filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Post::with(['user', 'book', 'likes'])
            ->withCount(['likes', 'comments']);

        if ($request->filled('book_id')) {
            $query->where('google_book_id', $request->query('book_id'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->query('user_id'));
        }

        if ($request->has('spoiler')) {
            $query->where('spoiler', filter_var($request->query('spoiler'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->has('has_book')) {
            $hasBook = filter_var($request->query('has_book'), FILTER_VALIDATE_BOOLEAN);
            $hasBook ? $query->whereNotNull('google_book_id') : $query->whereNull('google_book_id');
        }

        $posts = $query->latest()->paginate($request->integer('per_page', 15));

        return PostResource::collection($posts);
    }

    /**
     * List posts of followed users + authenticated user.
     */
    public function feed(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $followingIds = $user->following()->pluck('following_id')->toArray();
        $followingIds[] = $user->id;

        $posts = Post::whereIn('user_id', $followingIds)
            ->with(['user', 'book', 'likes'])
            ->withCount(['likes', 'comments'])
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return PostResource::collection($posts);
    }

    /**
     * Show a single post.
     */
    public function show(Post $post): PostResource
    {
        $post->load(['user', 'book', 'likes'])->loadCount(['likes', 'comments']);

        return new PostResource($post);
    }

    /**
     * Store a newly created post.
     */
    public function store(StorePostRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if (!empty($validated['google_book_id'])) {
            $book = Book::where('google_book_id', $validated['google_book_id'])->first();

            if (!$book) {
                $book = BookService::store($validated['google_book_id']);
                if (!$book) {
                    return response()->json(['message' => 'Livro não encontrado no Google Books.'], 404);
                }
            }

            if (!empty($validated['progress_page']) && $book->pages && $validated['progress_page'] > $book->pages) {
                return response()->json([
                    'message' => "A página informada ({$validated['progress_page']}) não pode ser maior que o total de páginas do livro ({$book->pages})."
                ], 422);
            }
        } else {
            $validated['progress_page'] = null;
        }

        $validated['user_id'] = $request->user()->id;
        $validated['spoiler'] = $validated['spoiler'] ?? false;

        $post = Post::create($validated);
        $post->load(['user', 'book', 'likes'])->loadCount(['likes', 'comments']);

        return (new PostResource($post))->response()->setStatusCode(201);
    }

    /**
     * Update an existing post.
     */
    public function update(UpdatePostRequest $request, Post $post): JsonResponse|PostResource
    {
        if ($post->user_id !== auth()->id()) {
            return response()->json(['message' => 'Você não tem autorização para editar este post.'], 403);
        }

        $validated = $request->validated();

        $bookId = array_key_exists('google_book_id', $validated)
            ? $validated['google_book_id']
            : $post->google_book_id;

        if (!empty($bookId)) {
            $book = Book::where('google_book_id', $bookId)->first();
            if (!$book) {
                $book = BookService::store($bookId);
                if (!$book) {
                    return response()->json(['message' => 'Livro não encontrado no Google Books.'], 404);
                }
            }

            $progressPage = array_key_exists('progress_page', $validated)
                ? $validated['progress_page']
                : $post->progress_page;

            if (!empty($progressPage) && $book->pages && $progressPage > $book->pages) {
                return response()->json([
                    'message' => "A página informada ({$progressPage}) não pode ser maior que o total de páginas do livro ({$book->pages})."
                ], 422);
            }
        } elseif (array_key_exists('google_book_id', $validated) && is_null($validated['google_book_id'])) {
            $validated['progress_page'] = null;
        }

        $post->update($validated);
        $post->load(['user', 'book', 'likes'])->loadCount(['likes', 'comments']);

        return new PostResource($post);
    }

    /**
     * Delete an existing post.
     */
    public function destroy(Post $post): Response|JsonResponse
    {
        if ($post->user_id !== auth()->id()) {
            return response()->json(['message' => 'Você não tem autorização para excluir este post.'], 403);
        }

        $post->delete();

        return response()->noContent(204);
    }

    /**
     * Toggle like on a post.
     */
    public function like(Post $post): JsonResponse
    {
        $userId = auth()->id();
        $like = $post->likes()->where('user_id', $userId)->first();

        if ($like) {
            $like->delete();
            $isLiked = false;
        } else {
            $post->likes()->create(['user_id' => $userId]);
            $isLiked = true;
        }

        $likesCount = $post->likes()->count();

        return response()->json([
            'is_liked' => $isLiked,
            'likes_count' => $likesCount,
        ]);
    }
}
