<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    // ──────────────────────────────────────────────
    //  Update Tests
    // ──────────────────────────────────────────────

    public function test_authenticated_user_can_update_user_email(): void
    {
        $admin = User::factory()->create();
        $user = User::factory()->create(['email' => 'original@example.com']);

        $updateData = ['email' => 'updated@example.com'];

        $response = $this->actingAs($admin, 'sanctum')
            ->put("/api/users/{$user->id}", $updateData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'type',
                'code_status',
                'result' => [
                    'id',
                    'email',
                    'is_enable',
                    'created_at',
                    'updated_at',
                ],
                'message',
            ])
            ->assertJson([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'User updated successfully.',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'updated@example.com',
        ]);
    }

    public function test_authenticated_user_can_update_user_is_enable(): void
    {
        $admin = User::factory()->create();
        $user = User::factory()->create(['is_enable' => true]);

        $response = $this->actingAs($admin, 'sanctum')
            ->put("/api/users/{$user->id}", ['is_enable' => false]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_enable' => false,
        ]);
    }

    public function test_authenticated_user_can_update_user_profile(): void
    {
        $admin = User::factory()->create();
        $user = User::factory()->create();

        $profileData = [
            'profile' => [
                'first_name' => 'John',
                'last_name' => 'Doe',
                'city' => 'Amsterdam',
                'country' => 'Netherlands',
                'mobile' => '+31612345678',
            ],
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->put("/api/users/{$user->id}", $profileData);

        $response->assertStatus(200)
            ->assertJsonFragment([
                'first_name' => 'John',
                'last_name' => 'Doe',
                'city' => 'Amsterdam',
                'country' => 'Netherlands',
                'mobile' => '+31612345678',
            ]);

        $this->assertDatabaseHas('profiles', [
            'user_id' => $user->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'city' => 'Amsterdam',
        ]);
    }

    public function test_update_user_email_must_be_unique(): void
    {
        $admin = User::factory()->create();
        User::factory()->create(['email' => 'taken@example.com']);
        $userToUpdate = User::factory()->create(['email' => 'update-me@example.com']);

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/users/{$userToUpdate->id}", ['email' => 'taken@example.com']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_update_user_allows_same_email_when_updating_self(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $user = User::factory()->create(['email' => 'user@example.com']);

        // Updating a different user to their own existing email should still fail
        $response = $this->actingAs($admin, 'sanctum')
            ->put("/api/users/{$user->id}", ['email' => 'user@example.com']);

        // This should pass because the email belongs to the user being updated
        $response->assertStatus(200);
    }

    public function test_update_user_partial_profile_update(): void
    {
        $admin = User::factory()->create();
        $user = User::factory()->create();
        // Create initial profile
        $user->profile()->create([
            'first_name' => 'Original',
            'last_name' => 'Name',
            'city' => 'Rotterdam',
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->put("/api/users/{$user->id}", [
                'profile' => ['first_name' => 'Updated'],
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('profiles', [
            'user_id' => $user->id,
            'first_name' => 'Updated',
            'last_name' => 'Name', // Unchanged
            'city' => 'Rotterdam', // Unchanged
        ]);
    }

    public function test_update_user_returns_404_for_nonexistent_user(): void
    {
        $admin = User::factory()->create();
        $nonexistentId = '00000000-0000-0000-0000-000000000000';

        $response = $this->actingAs($admin, 'sanctum')
            ->put("/api/users/{$nonexistentId}", ['email' => 'test@example.com']);

        $response->assertStatus(404)
            ->assertJson([
                'type' => 'ERROR',
                'code_status' => 404,
            ]);
    }

    public function test_update_user_requires_authentication(): void
    {
        $user = User::factory()->create();

        $response = $this->putJson("/api/users/{$user->id}", ['email' => 'test@example.com']);

        $response->assertStatus(401);
    }

    // ──────────────────────────────────────────────
    //  Delete (Soft Delete) Tests
    // ──────────────────────────────────────────────

    public function test_authenticated_user_can_delete_user(): void
    {
        $admin = User::factory()->create();
        $user = User::factory()->create();

        $response = $this->actingAs($admin, 'sanctum')
            ->delete("/api/users/{$user->id}");

        $response->assertStatus(200)
            ->assertJson([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'User deleted successfully.',
            ]);

        // The user should no longer be retrievable
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_delete_user_prevents_self_deletion(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->delete("/api/users/{$user->id}");

        $response->assertStatus(403)
            ->assertJson([
                'type' => 'ERROR',
                'code_status' => 403,
                'message' => 'You cannot delete your own account.',
            ]);

        // The user should still exist in the database
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_delete_user_returns_404_for_nonexistent_user(): void
    {
        $admin = User::factory()->create();
        $nonexistentId = '00000000-0000-0000-0000-000000000000';

        $response = $this->actingAs($admin, 'sanctum')
            ->delete("/api/users/{$nonexistentId}");

        $response->assertStatus(404)
            ->assertJson([
                'type' => 'ERROR',
                'code_status' => 404,
            ]);
    }

    public function test_delete_user_requires_authentication(): void
    {
        $user = User::factory()->create();

        $response = $this->deleteJson("/api/users/{$user->id}");

        $response->assertStatus(401);
    }

}
