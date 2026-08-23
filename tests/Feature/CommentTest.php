<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Book;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Teste: Um usuário autenticado pode listar comentários do topo de um post.
     */
    public function test_user_can_list_top_level_comments(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        Sanctum::actingAs($user);

        $post = Post::factory()->create([
            'google_book_id' => $book->google_book_id,
        ]);

        $comment = Comment::factory()->create([
            'post_id' => $post->id,
            'parent_id' => null,
        ]);

        $reply = Comment::factory()->create([
            'post_id' => $post->id,
            'parent_id' => $comment->id,
        ]);

        $response = $this->getJson("/api/comment/post/{$post->id}/top");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment([
                'id' => $comment->id,
            ]);
    }

    /**
     * Teste: Um usuário autenticado pode listar todos os comentários (incluindo respostas) de um post.
     */
    public function test_user_can_list_all_comments(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        Sanctum::actingAs($user);

        $post = Post::factory()->create([
            'google_book_id' => $book->google_book_id,
        ]);

        $comment = Comment::factory()->create([
            'post_id' => $post->id,
            'parent_id' => null,
        ]);

        $reply = Comment::factory()->create([
            'post_id' => $post->id,
            'parent_id' => $comment->id,
        ]);

        $response = $this->getJson("/api/comment/post/{$post->id}/all");

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    /**
     * Teste: Um usuário autenticado pode criar um comentário.
     */
    public function test_user_can_create_comment(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $post = Post::factory()->create([
            'google_book_id' => $book->google_book_id,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/comment', [
            'post_id' => $post->id,
            'comment' => 'This is a test comment.',
        ]);

        $response->assertStatus(200)
            ->assertJsonFragment([
                'post_id' => $post->id,
                'comment' => 'This is a test comment.',
                'user_id' => $user->id,
            ]);

        $this->assertDatabaseHas('comments', [
            'post_id' => $post->id,
            'comment' => 'This is a test comment.',
            'user_id' => $user->id,
        ]);
    }

    /**
     * Teste: Um usuário não autenticado não pode criar um comentário.
     */
    public function test_unauthenticated_user_cannot_create_comment(): void
    {
        $book = Book::factory()->create();
        $post = Post::factory()->create([
            'google_book_id' => $book->google_book_id,
        ]);

        $response = $this->postJson('/api/comment', [
            'post_id' => $post->id,
            'comment' => 'This is a test comment.',
        ]);

        $response->assertStatus(401);
    }

    /**
     * Teste: Um usuário autenticado pode deletar o seu próprio comentário.
     */
    public function test_user_can_delete_own_comment(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create();
        $post = Post::factory()->create([
            'google_book_id' => $book->google_book_id,
        ]);

        $comment = Comment::factory()->create([
            'user_id' => $user->id,
            'post_id' => $post->id,
        ]);

        $response = $this->deleteJson("/api/comment/{$comment->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('comments', [
            'id' => $comment->id,
        ]);
    }

    /**
     * Teste: Um usuário não pode deletar o comentário de outro usuário.
     */
    public function test_user_cannot_delete_other_users_comment(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create();
        $post = Post::factory()->create([
            'google_book_id' => $book->google_book_id,
        ]);

        $comment = Comment::factory()->create([
            'user_id' => $otherUser->id,
            'post_id' => $post->id,
        ]);

        $response = $this->deleteJson("/api/comment/{$comment->id}");

        $response->assertStatus(403);
        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
        ]);
    }
}
