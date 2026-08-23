<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\TextUI\Configuration\SpecificDeprecationToStopOnNotConfiguredException;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Método auxiliar para criar um livro de teste.
     */
    private function createBook(string $googleBookId = 'google-book-123'): Book
    {
        return Book::create([
            'google_book_id' => $googleBookId,
            'title' => 'Test Book Title',
            'description' => 'This is a test book description.',
            'link_image' => 'https://example.com/cover.jpg',
            'publisher' => 'Publisher Test',
            'pages' => '250',
            'genre' => 'Fiction',
            'authors' => ['John Doe', 'Jane Smith'],
            'published_date' => '2026-07-26',
            'isbn_10' => 'isbn10-' . $googleBookId,
            'isbn_13' => 'isbn13-' . $googleBookId,
        ]);
    }

    /**
     * Teste: Um usuário autenticado pode deletar a sua própria review.
     */
    public function test_user_can_delete_own_review(): void
    {
        // 1. Cria um usuário e faz a autenticação com Sanctum
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // 2. Cria um livro
        $book = $this->createBook();

        // 3. Cria uma review pertencente a este usuário e a este livro
        $review = Review::create([
            'user_id' => $user->id,
            'google_book_id' => $book->google_book_id,
            'rating' => 4.5,
            'review_text' => 'Great book!',
        ]);

        // 4. Executa a requisição DELETE para a rota correspondente
        $response = $this->deleteJson("/api/review/{$review->id}");

        // 5. Assegura que o status retornado seja 204 (No Content)
        $response->assertStatus(204);

        // 6. Assegura que a review foi deletada do banco de dados
        $this->assertDatabaseMissing('reviews', [
            'id' => $review->id,
        ]);
    }

    /**
     * Teste: Um usuário não pode deletar a review de outro usuário.
     */
    public function test_user_cannot_delete_other_users_review(): void
    {
        // 1. Cria dois usuários distintos e autentica apenas o primeiro
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        // 2. Cria o livro de teste
        $book = $this->createBook();

        // 3. Cria uma review para o outro usuário
        $review = Review::create([
            'user_id' => $otherUser->id,
            'google_book_id' => $book->google_book_id,
            'rating' => 3.0,
            'review_text' => 'Average book.',
        ]);

        // 4. Executa a requisição DELETE para a review do outro usuário
        $response = $this->deleteJson("/api/review/{$review->id}");

        // 5. Assegura que o status retornado seja 403 (Forbidden)
        $response->assertStatus(403);

        // 6. Assegura que a review NÃO foi removida do banco de dados
        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
        ]);
    }

    /**
     * Teste: Um usuário não autenticado não pode deletar nenhuma review.
     */
    public function test_unauthenticated_user_cannot_delete_review(): void
    {
        // 1. Cria o usuário e o livro de teste sem autenticar ninguém
        $user = User::factory()->create();
        $book = $this->createBook();

        // 2. Cria a review
        $review = Review::create([
            'user_id' => $user->id,
            'google_book_id' => $book->google_book_id,
            'rating' => 5,
            'review_text' => 'Amazing book!',
        ]);

        // 3. Executa a requisição DELETE sem passar tokens ou estar logado
        $response = $this->deleteJson("/api/review/{$review->id}");

        // 4. Assegura que o status retornado seja 401 (Unauthorized)
        $response->assertStatus(401);

        // 5. Assegura que a review continue no banco de dados
        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
        ]);
    }

    /**
     * Teste: Um usuário autenticado pode listar as reviews de um usuário específico.
     */
    public function test_user_can_list_reviews_by_user_id(): void
    {
        // 1. Cria o usuário autenticado e o usuário alvo das reviews
        $user = User::factory()->create();
        $targetUser = User::factory()->create();
        Sanctum::actingAs($user);

        // 2. Cria livros de teste
        $book1 = $this->createBook('google-book-1');
        $book2 = $this->createBook('google-book-2');

        // 3. Cria reviews para o usuário alvo
        $review1 = Review::create([
            'user_id' => $targetUser->id,
            'google_book_id' => $book1->google_book_id,
            'rating' => 5,
            'review_text' => 'Loved it!',
        ]);

        $review2 = Review::create([
            'user_id' => $targetUser->id,
            'google_book_id' => $book2->google_book_id,
            'rating' => 2,
            'review_text' => 'Not my style.',
        ]);

        // 4. Executa a requisição GET para listar as reviews do usuário alvo
        $response = $this->getJson("/api/review/user/{$targetUser->id}");

        // 5. Assegura que o status retornado seja 200 (OK)
        $response->assertStatus(200);

        // 6. Assegura a estrutura e conteúdo do JSON retornado
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'rating',
                    'review_text',
                    'book',
                    'user',
                ]
            ]
        ]);

        // Assegura que a quantidade retornada é exatamente 2
        $response->assertJsonCount(2, 'data');
    }

    public function test_user_can_update_your_own_review(): void {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = $this->createBook();

        $review = Review::create([
            'user_id' => $user->id,
            'google_book_id' => $book->google_book_id,
            'rating' => 5,
            'review_text' => 'Great book!',
        ]);

        $response = $this->putJson("/api/review/{$review->id}", [
            'rating' => 4.0,
            'review_text' => 'Good book!',
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 4.0,
            'review_text' => 'Good book!',
        ]);
    }

    public function test_user_cannot_update_other_users_review(): void {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $book = $this->createBook();

        $review = Review::create([
            'user_id' => $otherUser->id,
            'google_book_id' => $book->google_book_id,
            'rating' => 5,
            'review_text' => 'Great book!',
        ]);

        $response = $this->putJson("/api/review/{$review->id}", [
            'rating' => 4.0,
            'review_text' => 'Good book!',
        ]);

        $response->assertStatus(403);

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 5,
            'review_text' => 'Great book!',
        ]);
    }

    /**
     * Teste: Um usuário autenticado pode criar uma review quando o livro está em sua biblioteca.
     */
    public function test_user_can_create_review_when_book_in_library(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = $this->createBook();
        $user->books()->attach($book->google_book_id, ['status' => 1]);

        $response = $this->postJson('/api/review', [
            'google_book_id' => $book->google_book_id,
            'rating' => 4,
            'review_text' => 'Loved this book!',
        ]);

        $response->assertStatus(200)
            ->assertJsonFragment([
                'google_book_id' => $book->google_book_id,
                'rating' => 4,
                'review_text' => 'Loved this book!',
                'user_id' => $user->id,
            ]);

        $this->assertDatabaseHas('reviews', [
            'google_book_id' => $book->google_book_id,
            'rating' => 4,
            'review_text' => 'Loved this book!',
            'user_id' => $user->id,
        ]);
    }

    /**
     * Teste: Um usuário não pode criar uma review se o livro não está em sua biblioteca.
     */
    public function test_user_cannot_create_review_when_book_not_in_library(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = $this->createBook();

        $response = $this->postJson('/api/review', [
            'google_book_id' => $book->google_book_id,
            'rating' => 4,
            'review_text' => 'Loved this book!',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('reviews', [
            'google_book_id' => $book->google_book_id,
            'user_id' => $user->id,
        ]);
    }

    /**
     * Teste: Um usuário não autenticado não pode criar uma review.
     */
    public function test_unauthenticated_user_cannot_create_review(): void
    {
        $book = $this->createBook();

        $response = $this->postJson('/api/review', [
            'google_book_id' => $book->google_book_id,
            'rating' => 4,
            'review_text' => 'Loved this book!',
        ]);

        $response->assertStatus(401);
    }
}
