<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

class FollowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Teste: Um usuário autenticado pode seguir outro usuário.
     */
    public function test_user_can_follow_other_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/follow/{$otherUser->id}");

        $response->assertStatus(204);
        $this->assertDatabaseHas('followers', [
            'follower_id' => $user->id,
            'following_id' => $otherUser->id
        ]);
    }

    /**
     * Teste: Um usuário autenticado pode deixar de seguir outro usuário.
     */
    public function test_user_can_unfollow_other_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson("/api/follow/{$otherUser->id}");

        $response = $this->postJson("/api/follow/{$otherUser->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('followers', [
            'follower_id' => $user->id,
            'following_id' => $otherUser->id
        ]);
    }

    /**
     * Teste: Um usuário autenticado não pode seguir a si mesmo.
     */
    public function test_user_cannot_follow_himself(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/follow/{$user->id}");

        $response->assertStatus(422);
        $this->assertDatabaseMissing('followers', [
            'follower_id' => $user->id,
            'following_id' => $user->id
        ]);
    }

    /**
     * Teste: Um usuário autenticado pode ver seus seguidores.
     */
    public function test_user_can_list_followers(): void
    {
        $user = User::factory()->create();
        $follower1 = User::factory()->create();
        $follower2 = User::factory()->create();

        $user->followers()->attach($follower1->id);
        $user->followers()->attach($follower2->id);

        Sanctum::actingAs($user);

        $response = $this->getJson("/api/follow/{$user->id}/followers");

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    /**
     * Teste: Um usuário autenticado pode ver quem ele segue.
     */
    public function test_user_can_list_following(): void
    {
        $user = User::factory()->create();
        $following1 = User::factory()->create();
        $following2 = User::factory()->create();

        $user->following()->attach($following1->id);
        $user->following()->attach($following2->id);

        Sanctum::actingAs($user);

        $response = $this->getJson("/api/follow/{$user->id}/following");

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }
}
