<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffVerifyApiTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'phpunit-test-secret-0123456789abcdef';

    public function test_valid_credentials_are_accepted(): void
    {
        User::factory()->create([
            'username' => 'jsmith',
            'staff_id' => 'STF-001',
            'email' => 'jsmith@bitmap.local',
            'password' => 'correct-horse',
        ]);

        $response = $this->postJson('/api/auth/verify', [
            'identifier' => 'jsmith',
            'password' => 'correct-horse',
        ], ['X-SSO-Secret' => self::SECRET]);

        $response->assertOk()->assertJson([
            'valid' => true,
            'staff_id' => 'STF-001',
            'username' => 'jsmith',
            'email' => 'jsmith@bitmap.local',
            'role' => 'staff',
        ]);
    }

    public function test_email_identifier_is_accepted(): void
    {
        User::factory()->admin()->create([
            'username' => 'admin',
            'email' => 'admin@bitmap.local',
            'password' => 'correct-horse',
        ]);

        $response = $this->postJson('/api/auth/verify', [
            'identifier' => 'admin@bitmap.local',
            'password' => 'correct-horse',
        ], ['X-SSO-Secret' => self::SECRET]);

        $response->assertOk()->assertJson(['valid' => true, 'role' => 'admin']);
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['username' => 'jsmith', 'password' => 'correct-horse']);

        $this->postJson('/api/auth/verify', [
            'identifier' => 'jsmith',
            'password' => 'wrong',
        ], ['X-SSO-Secret' => self::SECRET])->assertStatus(401);
    }

    public function test_deactivated_user_is_rejected(): void
    {
        User::factory()->create([
            'username' => 'jsmith',
            'password' => 'correct-horse',
            'active' => false,
        ]);

        $this->postJson('/api/auth/verify', [
            'identifier' => 'jsmith',
            'password' => 'correct-horse',
        ], ['X-SSO-Secret' => self::SECRET])->assertStatus(401);
    }

    public function test_missing_or_wrong_service_secret_is_rejected(): void
    {
        User::factory()->create(['username' => 'jsmith', 'password' => 'correct-horse']);

        $this->postJson('/api/auth/verify', [
            'identifier' => 'jsmith',
            'password' => 'correct-horse',
        ])->assertUnauthorized();

        $this->postJson('/api/auth/verify', [
            'identifier' => 'jsmith',
            'password' => 'correct-horse',
        ], ['X-SSO-Secret' => 'wrong-secret'])->assertUnauthorized();
    }
}
