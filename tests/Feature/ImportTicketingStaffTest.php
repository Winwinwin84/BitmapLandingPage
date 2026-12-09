<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PDO;
use Tests\TestCase;

class ImportTicketingStaffTest extends TestCase
{
    use RefreshDatabase;

    public function test_imports_only_staff_users_from_ticketing_db(): void
    {
        $db = $this->makeTicketingFixture([
            ['ADM-0001', 'System Administrator', 'admin@local', 'staff', 1, 1],
            ['www', 'WWW', null, 'staff', 0, 1],
            ['CUST-1001', 'Jane Doe', 'jane@acme.com', 'customer', 0, 1],
        ]);

        $this->artisan('staff:import-ticketing', ['--db' => $db])->assertSuccessful();

        $this->assertDatabaseHas('users', ['staff_id' => 'ADM-0001', 'email' => 'admin@local', 'is_admin' => true]);
        $this->assertDatabaseHas('users', ['staff_id' => 'www', 'email' => 'www@staff.local']);
        $this->assertDatabaseMissing('users', ['staff_id' => 'CUST-1001']);
    }

    public function test_rerun_updates_instead_of_duplicating(): void
    {
        $db = $this->makeTicketingFixture([
            ['ADM-0001', 'System Administrator', 'admin@local', 'staff', 1, 1],
        ]);

        $this->artisan('staff:import-ticketing', ['--db' => $db])->assertSuccessful();
        $this->artisan('staff:import-ticketing', ['--db' => $db])->assertSuccessful();

        $this->assertSame(1, User::where('staff_id', 'ADM-0001')->count());
    }

    public function test_existing_user_is_linked_by_email_without_overwrite(): void
    {
        $existing = User::factory()->create(['email' => 'admin@local', 'staff_id' => null]);

        $db = $this->makeTicketingFixture([
            ['ADM-0001', 'System Administrator', 'admin@local', 'staff', 1, 1],
        ]);

        $this->artisan('staff:import-ticketing', ['--db' => $db])->assertSuccessful();

        $existing->refresh();
        $this->assertSame('ADM-0001', $existing->staff_id);
        $this->assertSame(1, User::where('email', 'admin@local')->count());
    }

    public function test_dry_run_writes_nothing(): void
    {
        $db = $this->makeTicketingFixture([
            ['ADM-0001', 'System Administrator', 'admin@local', 'staff', 1, 1],
        ]);

        $this->artisan('staff:import-ticketing', ['--db' => $db, '--dry-run' => true])->assertSuccessful();

        $this->assertSame(0, User::where('staff_id', 'ADM-0001')->count());
    }

    public function test_admin_can_import_via_admin_button(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin']);
        $db = $this->makeTicketingFixture([
            ['ADM-0001', 'System Administrator', 'admin@local', 'staff', 1, 1],
            ['CUST-1001', 'Jane Doe', 'jane@acme.com', 'customer', 0, 1],
        ]);

        $this->actingAs($admin)->post('/admin/users/import-ticketing', [
            'source' => 'sqlite',
            'path' => $db,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['staff_id' => 'ADM-0001']);
        $this->assertDatabaseMissing('users', ['staff_id' => 'CUST-1001']);
    }

    public function test_import_button_dry_run_writes_nothing(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin']);
        $db = $this->makeTicketingFixture([
            ['ADM-0001', 'System Administrator', 'admin@local', 'staff', 1, 1],
        ]);

        $this->actingAs($admin)->post('/admin/users/import-ticketing', [
            'source' => 'sqlite',
            'path' => $db,
            'dry_run' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, User::where('staff_id', 'ADM-0001')->count());
    }

    public function test_non_admin_cannot_use_import_button(): void
    {
        $manager = User::factory()->create(['username' => 'mgr']);
        $db = $this->makeTicketingFixture([]);

        $this->actingAs($manager)->post('/admin/users/import-ticketing', [
            'source' => 'sqlite',
            'path' => $db,
        ])->assertForbidden();
    }

    /**
     * @param  list<array{0:string,1:string,2:?string,3:string,4:int,5:int}>  $rows
     */
    private function makeTicketingFixture(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'portal').'.db';

        $pdo = new PDO('sqlite:'.$path);
        $pdo->exec('CREATE TABLE users (user_id TEXT UNIQUE, name TEXT, email TEXT, role TEXT, is_admin INTEGER, active INTEGER)');

        $stmt = $pdo->prepare('INSERT INTO users (user_id, name, email, role, is_admin, active) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($rows as $row) {
            $stmt->execute($row);
        }

        return $path;
    }
}
