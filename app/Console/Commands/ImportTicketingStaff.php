<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use PDO;

class ImportTicketingStaff extends Command
{
    protected $signature = 'staff:import-ticketing
        {--db= : Path to the support-portal SQLite file, or a pgsql DSN (pgsql:host=...;dbname=...)}
        {--db-user= : Username for pgsql connections}
        {--db-password= : Password for pgsql connections}
        {--dry-run : Report what would be imported without writing anything}';

    protected $description = 'Import staff (internal) users from the ticketing system into the Staff Hub staff directory';

    public function handle(): int
    {
        $source = (string) $this->option('db');

        if (blank($source)) {
            $this->error('Provide --db with a SQLite file path or a pgsql DSN.');

            return self::FAILURE;
        }

        try {
            $rows = $this->fetchStaff($source);
        } catch (\Throwable $e) {
            $this->error('Could not read ticketing users: '.$e->getMessage());

            return self::FAILURE;
        }

        if ($rows === []) {
            $this->warn('No staff users found in the ticketing database.');

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        $created = $updated = $skipped = 0;

        foreach ($rows as $row) {
            $result = $this->importRow($row, $dryRun);

            match ($result) {
                'created' => $created++,
                'updated' => $updated++,
                default => $skipped++,
            };
        }

        $verb = $dryRun ? 'Would create' : 'Created';
        $this->info(sprintf('%s: %d, Updated: %d, Skipped: %d%s', $verb, $created, $updated, $skipped, $dryRun ? ' (dry run)' : ''));

        return self::SUCCESS;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchStaff(string $source): array
    {
        if (is_file($source)) {
            $pdo = new PDO('sqlite:'.$source);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            return $pdo->query("SELECT user_id, name, email, is_admin, active FROM users WHERE role = 'staff' ORDER BY user_id")
                ->fetchAll(PDO::FETCH_ASSOC);
        }

        $pdo = new PDO($source, $this->option('db-user'), $this->option('db-password'));
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        return $pdo->query("SELECT user_id, name, email, is_admin, active FROM users WHERE role = 'staff' ORDER BY user_id")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function importRow(array $row, bool $dryRun): string
    {
        $staffId = trim((string) $row['user_id']);
        $email = trim((string) ($row['email'] ?? '')) ?: null;
        $name = trim((string) $row['name']) ?: $staffId;

        $existing = User::where('staff_id', $staffId)->first()
            ?? ($email !== null ? User::where('email', $email)->first() : null);

        if ($existing) {
            if ($dryRun) {
                $this->line("  update  {$staffId} (matches existing user #{$existing->id} {$existing->email})");

                return 'updated';
            }

            $existing->update([
                'staff_id' => $existing->staff_id ?? $staffId,
                'active' => (bool) $row['active'],
            ]);
            $this->line("  updated {$staffId} -> {$existing->email}");

            return 'updated';
        }

        $username = $this->uniqueUsername($staffId);
        $email = $this->uniqueEmail($email ?? Str::lower($staffId).'@staff.local');

        if ($dryRun) {
            $this->line("  create  {$staffId} ({$name} <{$email}>)");

            return 'created';
        }

        User::create([
            'name' => $name,
            'username' => $username,
            'staff_id' => $staffId,
            'email' => $email,
            // Random unusable password: these accounts sign in via Staff Hub / SSO.
            'password' => Str::random(64),
            'is_admin' => (bool) $row['is_admin'],
            'active' => (bool) $row['active'],
        ]);
        $this->line("  created {$staffId} -> {$email} (password reset required for direct login)");

        return 'created';
    }

    private function uniqueUsername(string $staffId): string
    {
        $base = Str::lower(preg_replace('/[^A-Za-z0-9_-]/', '', $staffId)) ?: 'staff';
        $username = $base;

        while (User::where('username', $username)->exists()) {
            $username = $base.'-'.Str::lower(Str::random(4));
        }

        return $username;
    }

    private function uniqueEmail(string $email): string
    {
        $candidate = $email;

        while (User::where('email', $candidate)->exists()) {
            [$local, $domain] = explode('@', $email, 2);
            $candidate = $local.'+'.Str::lower(Str::random(4)).'@'.$domain;
        }

        return $candidate;
    }
}
