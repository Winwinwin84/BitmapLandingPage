<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;
use PDO;

class StaffImportService
{
    /**
     * Import staff (internal) users from a ticketing-system database.
     * Customers are never touched. Idempotent: matches by staff_id, then email.
     *
     * @return array{created: int, updated: int, skipped: int, lines: list<string>}
     */
    public function importFrom(PDO $pdo, bool $dryRun = false): array
    {
        $rows = $pdo->query("SELECT user_id, name, email, is_admin, active FROM users WHERE role = 'staff' ORDER BY user_id")
            ->fetchAll(PDO::FETCH_ASSOC);

        $summary = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'lines' => []];

        foreach ($rows as $row) {
            $before = count($this->lines);
            $result = $this->importRow($row, $dryRun);
            $summary[$result]++;
            if (count($this->lines) > $before) {
                $summary['lines'][] = end($this->lines);
            }
        }

        return $summary;
    }

    /** @var list<string> */
    private array $lines = [];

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
                $this->log("update  {$staffId} (matches existing user #{$existing->id} {$existing->email})");

                return 'updated';
            }

            $existing->update([
                'staff_id' => $existing->staff_id ?? $staffId,
                'active' => (bool) $row['active'],
            ]);
            $this->log("updated {$staffId} -> {$existing->email}");

            return 'updated';
        }

        $username = $this->uniqueUsername($staffId);
        $email = $this->uniqueEmail($email ?? Str::lower($staffId).'@staff.local');

        if ($dryRun) {
            $this->log("create  {$staffId} ({$name} <{$email}>)");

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
        $this->log("created {$staffId} -> {$email} (password reset required for direct login)");

        return 'created';
    }

    private function log(string $message): void
    {
        $this->lines[] = $message;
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
