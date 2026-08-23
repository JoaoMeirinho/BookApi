<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use App\Models\Book;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

class BookUserTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Teste: Um usuário autenticado pode listar seus livros da biblioteca.
     */
    public function test_user_can_list_library_books(): void
    {
        $user = User::factory()->create();
        $book1 = Book::factory()->create();
        $book2 = Book::factory()->create();

        $user->books()->attach($book1->google_book_id, ['status' => 1]);
        $user->books()->attach($book2->google_book_id, ['status' => 2]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/library');

        $response->assertStatus(200)
            ->assertJsonCount(2)
            ->assertJsonFragment([
                'google_book_id' => $book1->google_book_id,
            ])
            ->assertJsonFragment([
                'google_book_id' => $book2->google_book_id,
            ]);
    }

    /**
     * Teste: Um usuário não autenticado não pode listar os livros da biblioteca.
     */
    public function test_unauthenticated_user_cannot_list_library_books(): void
    {
        $response = $this->getJson('/api/library');

        $response->assertStatus(401);
    }

    /**
     * Teste: Um usuário autenticado pode adicionar um livro (que já existe no banco) à sua biblioteca.
     */
    public function test_user_can_add_existing_book_to_library(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create([
            'google_book_id' => 'existing-book-id',
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/books', [
            'google_book_id' => 'existing-book-id',
            'status' => 1,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('book_user', [
            'user_id' => $user->id,
            'google_book_id' => 'existing-book-id',
            'status' => 1,
        ]);
    }

    /**
     * Teste: Um usuário autenticado pode adicionar um livro (que NÃO existe no banco) à sua biblioteca.
     * O livro deve ser buscado na API do Google Books primeiro.
     */
    public function test_user_can_add_uncached_book_to_library(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'https://www.googleapis.com/books/v1/volumes/uncached-book-id*' => Http::response([
                'id' => 'uncached-book-id',
                'volumeInfo' => [
                    'title' => 'Google Book Test Title',
                    'description' => 'Description',
                    'imageLinks' => [
                        'thumbnail' => 'https://example.com/thumbnail.jpg',
                    ],
                    'publisher' => 'Publisher',
                    'pageCount' => 200,
                    'categories' => ['Comedy'],
                    'authors' => ['John Smith'],
                    'publishedDate' => '2026-01-01',
                    'industryIdentifiers' => [
                        ['identifier' => '1234567890'],
                        ['identifier' => '1234567890123'],
                    ],
                ],
            ], 200),
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/books', [
            'google_book_id' => 'uncached-book-id',
            'status' => 2,
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('books', [
            'google_book_id' => 'uncached-book-id',
            'title' => 'Google Book Test Title',
        ]);

        $this->assertDatabaseHas('book_user', [
            'user_id' => $user->id,
            'google_book_id' => 'uncached-book-id',
            'status' => 2,
        ]);
    }

    /**
     * Teste: Um usuário não autenticado não pode adicionar um livro à biblioteca.
     */
    public function test_unauthenticated_user_cannot_add_book_to_library(): void
    {
        $response = $this->postJson('/api/books', [
            'google_book_id' => 'some-book-id',
            'status' => 1,
        ]);

        $response->assertStatus(401);
    }
}
