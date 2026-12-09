<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_user_with_staff_id(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin']);

        $response = $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Jane Doe',
            'username' => 'jane',
            'staff_id' => 'STAFF-042',
            'email' => 'jane@nordvik.local',
            'password' => 'Secret123',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', [
            'username' => 'jane',
            'staff_id' => 'STAFF-042',
            'active' => true,
        ]);
    }

    public function test_staff_id_must_be_unique(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin']);
        User::factory()->create(['username' => 'other', 'staff_id' => 'STAFF-042']);

        $response = $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Clash',
            'username' => 'clash',
            'staff_id' => 'STAFF-042',
            'email' => 'clash@nordvik.local',
            'password' => 'Secret123',
        ]);

        $response->assertSessionHasErrors('staff_id');
    }

    public function test_admin_can_update_staff_id_and_reset_password(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin']);
        $user = User::factory()->create(['username' => 'jane', 'email' => 'jane@nordvik.local']);

        $response = $this->actingAs($admin)->put("/admin/users/{$user->id}", [
            'staff_id' => 'STAFF-100',
            'password' => 'NewSecret123',
        ]);

        $response->assertSessionHasNoErrors();
        $user->refresh();
        $this->assertSame('STAFF-100', $user->staff_id);
        $this->assertTrue(Hash::check('NewSecret123', $user->password));
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin']);
        $user = User::factory()->create([
            'username' => 'jane',
            'password' => Hash::make('Secret123'),
        ]);

        $this->actingAs($admin)->put("/admin/users/{$user->id}", ['active' => 0])
            ->assertSessionHasNoErrors();

        $this->post('/logout');

        $this->post('/login', ['email' => 'jane', 'password' => 'Secret123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_cannot_demote_or_deactivate_self(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin']);

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'is_admin' => 0,
            'active' => 0,
        ])->assertSessionHasNoErrors();

        $admin->refresh();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue($admin->active);
    }

    public function test_non_admin_cannot_update_users(): void
    {
        $manager = User::factory()->create(['username' => 'mgr']);
        $user = User::factory()->create(['username' => 'jane']);

        $this->actingAs($manager)->put("/admin/users/{$user->id}", ['staff_id' => 'STAFF-999'])
            ->assertForbidden();
    }
}
