<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlipPlayApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_and_validation_flow(): void
    {
        Media::create([
            'title' => 'Test Anime',
            'type' => 'anime',
            'genres' => ['Action'],
            'score' => 9,
            'total_units' => 12,
        ]);

        $this->getJson('/api/media')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Test Anime');

        $this->postJson('/api/auth/register', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_login_logout_and_session_profile(): void
    {
        $user = User::factory()->create([
            'password' => 'password123',
            'role' => User::ROLE_USER,
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $login->assertOk()->assertJsonStructure([
            'data' => ['access_token', 'user'],
        ]);

        $token = $login->json('data.access_token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_user_cannot_access_creator_studio(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $token = auth('api')->login($user);

        $this->withToken($token)
            ->getJson('/api/studio/media')
            ->assertForbidden();
    }

    public function test_creator_can_create_media_with_poster(): void
    {
        Storage::fake('public');
        $creator = User::factory()->create(['role' => User::ROLE_CREATOR]);
        $this->actingAs($creator, 'api');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        $response = $this->post('/api/studio/media', [
                'title' => 'Uploaded Anime',
                'type' => 'anime',
                'genres' => ['Action', 'Drama'],
                'score' => 8.5,
                'total_units' => 24,
                'poster' => UploadedFile::fake()->createWithContent('cover.png', $png),
        ]);

        $response->assertCreated();
        $this->assertNotNull(Media::where('title', 'Uploaded Anime')->first()?->poster_path);
        Storage::disk('public')->assertExists(Media::where('title', 'Uploaded Anime')->first()->poster_path);
    }

    public function test_collection_owner_rules(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_USER]);
        $other = User::factory()->create(['role' => User::ROLE_USER]);
        $media = Media::create([
            'title' => 'Collection Title',
            'type' => 'manga',
            'genres' => ['Drama'],
            'score' => 7,
            'total_units' => 50,
        ]);
        $this->actingAs($owner, 'api')
            ->postJson("/api/users/{$owner->id}/collection", ['media_id' => $media->id])
            ->assertCreated();

        $this->actingAs($owner, 'api')
            ->postJson("/api/users/{$owner->id}/collection", ['media_id' => $media->id])
            ->assertConflict();

        $this->actingAs($other, 'api')
            ->getJson("/api/users/{$owner->id}/collection")
            ->assertForbidden();
    }
}
