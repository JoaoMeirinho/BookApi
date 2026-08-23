<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use App\Models\Book;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

class BookTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Teste: Listagem de livros cadastrados.
     */
    public function test_list_books(): void
    {
        Book::factory()->count(3)->create();

        $response = $this->getJson('/api/books');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'google_book_id',
                        'title',
                        'author',
                        'description',
                        'link_image',
                        'publisher',
                        'pages',
                        'published_year',
                        'genre',
                        'isbn_13',
                        'isbn_10',
                        'reviews',
                    ]
                ]
            ]);
    }

    /**
     * Teste: Mostrar detalhes de um livro que já está no banco de dados.
     */
    public function test_show_existing_book(): void
    {
        $book = Book::factory()->create([
            'google_book_id' => 'existing-book-id',
        ]);

        $response = $this->getJson('/api/books/existing-book-id');

        $response->assertStatus(200)
            ->assertJson([
                'google_book_id' => 'existing-book-id',
                'title' => $book->title,
            ]);
    }

    /**
     * Teste: Mostrar detalhes de um livro que NÃO está no banco de dados.
     * Deve buscar da API do Google, salvar localmente e retornar.
     */
    public function test_show_non_existing_book_fetches_from_google(): void
    {
        Http::fake([
            'https://www.googleapis.com/books/v1/volumes/new-google-book-id*' => Http::response([
                'id' => 'new-google-book-id',
                'volumeInfo' => [
                    'title' => 'Google Book Test Title',
                    'description' => 'Description from Google Books API',
                    'imageLinks' => [
                        'thumbnail' => 'https://example.com/thumbnail.jpg',
                    ],
                    'publisher' => 'Google Publisher',
                    'pageCount' => 150,
                    'categories' => ['Drama'],
                    'authors' => ['Jane Doe'],
                    'publishedDate' => '2026-05-10',
                    'industryIdentifiers' => [
                        ['identifier' => '1098765432'],
                        ['identifier' => '1098765432109'],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/api/books/new-google-book-id');

        $response->assertSuccessful()
            ->assertJson([
                'google_book_id' => 'new-google-book-id',
                'title' => 'Google Book Test Title',
                'author' => 'Jane Doe',
                'published_year' => '2026',
            ]);

        $this->assertDatabaseHas('books', [
            'google_book_id' => 'new-google-book-id',
            'title' => 'Google Book Test Title',
        ]);
    }

    /**
     * Teste: Mostrar detalhes de um livro inexistente que também falha na API do Google.
     */
    public function test_show_non_existing_book_not_found_on_google(): void
    {
        Http::fake([
            'https://www.googleapis.com/books/v1/volumes/invalid-google-book-id*' => Http::response([
                'error' => [
                    'message' => 'The volume ID could not be found.',
                ]
            ], 404),
        ]);

        $response = $this->getJson('/api/books/invalid-google-book-id');

        $response->assertStatus(404);
    }
}
