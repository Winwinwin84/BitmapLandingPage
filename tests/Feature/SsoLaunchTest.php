<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SsoLaunchTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_launch_sso(): void
    {
        $this->get('/sso/launch/tracker')->assertRedirect('/login');
    }

    public function test_authenticated_user_is_redirected_with_signed_token(): void
    {
        $user = User::factory()->create(['staff_id' => 'STAFF-042']);

        $response = $this->actingAs($user)->get('/sso/launch/tracker');

        $response->assertRedirectContains('http://tracker.test/sso/consume?token=');

        $token = $this->extractToken($response->headers->get('Location'));
        $payload = $this->decodeAndVerify($token);

        $this->assertSame('STAFF-042', $payload['sub']);
        $this->assertSame($user->email, $payload['email']);
        $this->assertSame('staff', $payload['role']);
        $this->assertArrayHasKey('jti', $payload);
        $this->assertGreaterThan(now()->getTimestamp(), $payload['exp']);
    }

    public function test_admin_gets_admin_role_in_token(): void
    {
        $admin = User::factory()->admin()->create(['staff_id' => 'STAFF-001']);

        $response = $this->actingAs($admin)->get('/sso/launch/tracker');

        $payload = $this->decodeAndVerify($this->extractToken($response->headers->get('Location')));
        $this->assertSame('admin', $payload['role']);
    }

    public function test_users_without_staff_id_fall_back_to_user_key(): void
    {
        $user = User::factory()->create(['staff_id' => null]);

        $response = $this->actingAs($user)->get('/sso/launch/tracker');

        $payload = $this->decodeAndVerify($this->extractToken($response->headers->get('Location')));
        $this->assertSame('user-'.$user->id, $payload['sub']);
    }

    public function test_ticketing_service_can_be_launched(): void
    {
        $user = User::factory()->create(['staff_id' => 'STAFF-042']);

        $response = $this->actingAs($user)->get('/sso/launch/ticketing');

        $response->assertRedirectContains('http://ticketing.test/sso/consume?token=');
    }

    public function test_unknown_service_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/sso/launch/unknown')->assertNotFound();
    }

    private function extractToken(string $location): string
    {
        parse_str(parse_url($location, PHP_URL_QUERY) ?: '', $query);

        $this->assertArrayHasKey('token', $query);

        return $query['token'];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeAndVerify(string $token): array
    {
        [$encoded, $signature] = explode('.', $token, 2);
        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', $encoded, config('sso.services.tracker.secret'), true)), '+/', '-_'), '=');

        $this->assertTrue(hash_equals($expected, $signature), 'Token signature mismatch.');

        return json_decode(base64_decode(strtr($encoded, '-_', '+/')), true);
    }
}
