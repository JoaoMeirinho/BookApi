<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Like;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Teste: Usuário autenticado pode criar um post simples (sem livro e sem página).
     */
    public function test_user_can_create_simple_post(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $payload = [
            'content' => 'Este é um post simples sobre o hábito de leitura.',
            'spoiler' => false,
        ];

        $response = $this->postJson('/api/posts', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.content', $payload['content'])
            ->assertJsonPath('data.spoiler', false)
            ->assertJsonPath('data.google_book_id', null)
            ->assertJsonPath('data.book', null)
            ->assertJsonPath('data.progress_page', null)
            ->assertJsonPath('data.progress_percentage', null)
            ->assertJsonPath('data.is_owner', true);

        $this->assertDatabaseHas('posts', [
            'user_id' => $user->id,
            'content' => $payload['content'],
            'google_book_id' => null,
            'progress_page' => null,
            'spoiler' => 0,
        ]);
    }

    /**
     * Teste: Usuário autenticado pode criar um post marcando um livro e com página de progresso.
     */
    public function test_user_can_create_post_with_book_and_progress_page(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create([
            'pages' => 300,
        ]);
        Sanctum::actingAs($user);

        $payload = [
            'content' => 'Que reviravolta incrível no meio deste livro!',
            'google_book_id' => $book->google_book_id,
            'progress_page' => 150,
            'spoiler' => true,
        ];

        $response = $this->postJson('/api/posts', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.content', $payload['content'])
            ->assertJsonPath('data.spoiler', true)
            ->assertJsonPath('data.book.google_book_id', $book->google_book_id)
            ->assertJsonPath('data.progress_page', 150)
            ->assertJsonPath('data.progress_percentage', 50);

        $this->assertDatabaseHas('posts', [
            'user_id' => $user->id,
            'google_book_id' => $book->google_book_id,
            'progress_page' => 150,
            'spoiler' => 1,
        ]);
    }

    /**
     * Teste: Usuário autenticado pode criar um post marcando um livro sem informar página.
     */
    public function test_user_can_create_post_with_book_without_progress_page(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        Sanctum::actingAs($user);

        $payload = [
            'content' => 'Iniciando a leitura deste clássico!',
            'google_book_id' => $book->google_book_id,
        ];

        $response = $this->postJson('/api/posts', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.book.google_book_id', $book->google_book_id)
            ->assertJsonPath('data.progress_page', null)
            ->assertJsonPath('data.progress_percentage', null);
    }

    /**
     * Teste: Validação impede informar página de progresso quando nenhum livro for referenciado.
     */
    public function test_cannot_set_progress_page_without_book(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $payload = [
            'content' => 'Tentando colocar página sem livro...',
            'progress_page' => 50,
        ];

        $response = $this->postJson('/api/posts', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['progress_page']);
    }

    /**
     * Teste: Validação impede informar página maior do que o total de páginas do livro.
     */
    public function test_cannot_set_progress_page_exceeding_book_pages(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create([
            'pages' => 200,
        ]);
        Sanctum::actingAs($user);

        $payload = [
            'content' => 'Passou do final do livro...',
            'google_book_id' => $book->google_book_id,
            'progress_page' => 250,
        ];

        $response = $this->postJson('/api/posts', $payload);

        $response->assertStatus(422);
    }

    /**
     * Teste: Usuário não autenticado não pode criar post.
     */
    public function test_unauthenticated_user_cannot_create_post(): void
    {
        $response = $this->postJson('/api/posts', [
            'content' => 'Post anônimo não permitido.',
        ]);

        $response->assertStatus(401);
    }

    /**
     * Teste: Qualquer pessoa (mesmo não autenticada) pode listar posts publicamente.
     */
    public function test_public_can_list_posts(): void
    {
        Post::factory()->count(3)->create();

        $response = $this->getJson('/api/posts');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    /**
     * Teste: Qualquer pessoa pode ver um post específico publicamente.
     */
    public function test_public_can_show_single_post(): void
    {
        $post = Post::factory()->create();

        $response = $this->getJson("/api/posts/{$post->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $post->id)
            ->assertJsonPath('data.content', $post->content);
    }

    /**
     * Teste: Listagem filtra por livro e por spoiler.
     */
    public function test_can_filter_posts_by_book_and_spoiler(): void
    {
        $book1 = Book::factory()->create();
        $book2 = Book::factory()->create();

        Post::factory()->create([
            'google_book_id' => $book1->google_book_id,
            'spoiler' => true,
        ]);
        Post::factory()->create([
            'google_book_id' => $book1->google_book_id,
            'spoiler' => false,
        ]);
        Post::factory()->create([
            'google_book_id' => $book2->google_book_id,
            'spoiler' => false,
        ]);

        // Filtro por livro
        $response = $this->getJson("/api/posts?book_id={$book1->google_book_id}");
        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');

        // Filtro por spoiler
        $responseSpoiler = $this->getJson("/api/posts?book_id={$book1->google_book_id}&spoiler=1");
        $responseSpoiler->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    /**
     * Teste: Feed retorna posts de usuários seguidos e do próprio usuário.
     */
    public function test_feed_returns_followed_users_posts(): void
    {
        $user = User::factory()->create();
        $followedUser = User::factory()->create();
        $otherUser = User::factory()->create();

        // Seguir o usuário
        $user->following()->attach($followedUser->id);

        Post::factory()->create(['user_id' => $followedUser->id]);
        Post::factory()->create(['user_id' => $user->id]);
        Post::factory()->create(['user_id' => $otherUser->id]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/posts/feed');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    /**
     * Teste: Autor pode atualizar seu próprio post.
     */
    public function test_user_can_update_own_post(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['pages' => 300]);
        $post = Post::factory()->create([
            'user_id' => $user->id,
            'google_book_id' => $book->google_book_id,
            'progress_page' => 50,
            'content' => 'Texto antigo',
            'spoiler' => false,
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson("/api/posts/{$post->id}", [
            'content' => 'Texto atualizado e com spoiler',
            'spoiler' => true,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.content', 'Texto atualizado e com spoiler')
            ->assertJsonPath('data.spoiler', true);

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'content' => 'Texto atualizado e com spoiler',
            'spoiler' => 1,
        ]);
    }

    /**
     * Teste: Usuário não pode atualizar post de outra pessoa.
     */
    public function test_user_cannot_update_other_users_post(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $post = Post::factory()->create([
            'user_id' => $owner->id,
            'content' => 'Original',
        ]);

        Sanctum::actingAs($otherUser);

        $response = $this->putJson("/api/posts/{$post->id}", [
            'content' => 'Tentativa de alteração maliciosa',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Teste: Autor pode deletar o próprio post.
     */
    public function test_user_can_delete_own_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $response = $this->deleteJson("/api/posts/{$post->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    /**
     * Teste: Usuário não pode deletar post de outro usuário.
     */
    public function test_user_cannot_delete_other_users_post(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $owner->id]);

        Sanctum::actingAs($otherUser);

        $response = $this->deleteJson("/api/posts/{$post->id}");

        $response->assertStatus(403);
        $this->assertDatabaseHas('posts', ['id' => $post->id]);
    }

    /**
     * Teste: Curtir e descurtir post (toggle like).
     */
    public function test_user_can_toggle_like_on_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        Sanctum::actingAs($user);

        // Primeiro clique: curtir
        $responseLike = $this->postJson("/api/posts/{$post->id}/like");
        $responseLike->assertStatus(200)
            ->assertJson([
                'is_liked' => true,
                'likes_count' => 1,
            ]);

        $this->assertDatabaseHas('likes', [
            'user_id' => $user->id,
            'post_id' => $post->id,
        ]);

        // Segundo clique: descurtir
        $responseUnlike = $this->postJson("/api/posts/{$post->id}/like");
        $responseUnlike->assertStatus(200)
            ->assertJson([
                'is_liked' => false,
                'likes_count' => 0,
            ]);

        $this->assertDatabaseMissing('likes', [
            'user_id' => $user->id,
            'post_id' => $post->id,
        ]);
    }

    /**
     * Teste: Usuário não autenticado não pode curtir post.
     */
    public function test_unauthenticated_user_cannot_like_post(): void
    {
        $post = Post::factory()->create();

        $response = $this->postJson("/api/posts/{$post->id}/like");

        $response->assertStatus(401);
    }
}
