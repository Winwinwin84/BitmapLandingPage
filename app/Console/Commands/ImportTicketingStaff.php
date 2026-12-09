<?php

namespace App\Console\Commands;

use App\Services\StaffImportService;
use Illuminate\Console\Command;
use PDO;

class ImportTicketingStaff extends Command
{
    protected $signature = 'staff:import-ticketing
        {--db= : Path to the support-portal SQLite file, or a pgsql DSN (pgsql:host=...;dbname=...)}
        {--db-user= : Username for pgsql connections}
        {--db-password= : Password for pgsql connections}
        {--dry-run : Report what would be imported without writing anything}';

    protected $description = 'Import staff (internal) users from the ticketing system into the Staff Hub staff directory';

    public function handle(StaffImportService $importer): int
    {
        $source = (string) $this->option('db');

        if (blank($source)) {
            $this->error('Provide --db with a SQLite file path or a pgsql DSN.');

            return self::FAILURE;
        }

        try {
            $pdo = is_file($source)
                ? new PDO('sqlite:'.$source)
                : new PDO($source, $this->option('db-user'), $this->option('db-password'));
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (\Throwable $e) {
            $this->error('Could not connect to ticketing database: '.$e->getMessage());

            return self::FAILURE;
        }

        $summary = $importer->importFrom($pdo, (bool) $this->option('dry-run'));

        foreach ($summary['lines'] as $line) {
            $this->line('  '.$line);
        }

        $verb = $this->option('dry-run') ? 'Would create' : 'Created';
        $this->info(sprintf('%s: %d, Updated: %d, Skipped: %d%s', $verb, $summary['created'], $summary['updated'], $summary['skipped'], $this->option('dry-run') ? ' (dry run)' : ''));

        return self::SUCCESS;
    }
}
