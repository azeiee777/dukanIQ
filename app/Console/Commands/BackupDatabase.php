<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

/**
 * Writes a complete, restorable copy of the MySQL database to
 * storage/app/private/backups. Runs before every deployment's migrations, and
 * fails the deployment if it cannot finish. Uses PDO only, because shared
 * hosting does not reliably allow mysqldump.
 *
 * Restore: gunzip -c FILE.sql.gz | mysql -u USER -p DATABASE
 */
class BackupDatabase extends Command
{
    protected $signature = 'db:backup {--keep=14 : How many backups to keep}';

    protected $description = 'Back up the database before a deployment';

    /** Rebuilt on their own; only their structure is saved. */
    private const STRUCTURE_ONLY = ['cache', 'cache_locks', 'sessions'];

    public function handle(): int
    {
        $connection = DB::connection();

        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->error('db:backup supports MySQL and MariaDB only.');

            return self::FAILURE;
        }

        $directory = storage_path('app/private/backups');
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException("Cannot create {$directory}");
        }

        $file = $directory . '/' . $connection->getDatabaseName() . '-' . now()->format('Ymd-His') . '.sql.gz';
        $partial = $file . '.partial';
        $pdo = $connection->getPdo();
        $gz = gzopen($partial, 'wb6') ?: throw new RuntimeException("Cannot write {$partial}");
        chmod($partial, 0600);

        // One consistent moment in time, without blocking anyone using the app.
        $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');

        try {
            $this->write($gz, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
            $total = 0;

            foreach ($pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN) as $table) {
                $total += $this->dumpTable($pdo, $gz, $table);
            }

            $this->write($gz, "\nSET FOREIGN_KEY_CHECKS=1;\n-- complete\n");
        } finally {
            $pdo->exec('ROLLBACK');
            $closed = gzclose($gz);
        }

        if (! $closed || ! $this->endsCleanly($partial)) {
            throw new RuntimeException('The backup file is incomplete.');
        }

        rename($partial, $file);
        $this->prune($directory, max(1, (int) $this->option('keep')));
        $this->info(sprintf('Backed up %s rows to %s (%s KB)', number_format($total), basename($file), number_format(filesize($file) / 1024, 1)));

        return self::SUCCESS;
    }

    private function dumpTable(PDO $pdo, $gz, string $table): int
    {
        $name = '`' . str_replace('`', '``', $table) . '`';
        $create = $pdo->query("SHOW CREATE TABLE {$name}")->fetch(PDO::FETCH_NUM)[1];
        $this->write($gz, "\nDROP TABLE IF EXISTS {$name};\n{$create};\n");

        if (in_array($table, self::STRUCTURE_ONLY, true)) {
            return 0;
        }

        $rows = 0;
        $batch = [];
        foreach ($pdo->query("SELECT * FROM {$name}", PDO::FETCH_NUM) as $row) {
            $batch[] = '(' . implode(',', array_map(fn ($value) => $value === null ? 'NULL' : $pdo->quote((string) $value), $row)) . ')';
            $rows++;

            if (count($batch) === 200) {
                $this->write($gz, "INSERT INTO {$name} VALUES\n" . implode(",\n", $batch) . ";\n");
                $batch = [];
            }
        }

        if ($batch) {
            $this->write($gz, "INSERT INTO {$name} VALUES\n" . implode(",\n", $batch) . ";\n");
        }

        $expected = (int) $pdo->query("SELECT COUNT(*) FROM {$name}")->fetchColumn();
        if ($expected !== $rows) {
            throw new RuntimeException("Backup of {$table} has {$rows} rows, expected {$expected}.");
        }

        return $rows;
    }

    private function write($gz, string $text): void
    {
        // A full disk must stop the deployment, not produce half a backup.
        if (gzwrite($gz, $text) !== strlen($text)) {
            throw new RuntimeException('Could not write the backup (is the disk full?).');
        }
    }

    private function endsCleanly(string $file): bool
    {
        $tail = '';
        $gz = gzopen($file, 'rb');
        while (! gzeof($gz)) {
            $tail = substr($tail . gzread($gz, 65536), -32);
        }
        gzclose($gz);

        return str_ends_with($tail, "-- complete\n");
    }

    private function prune(string $directory, int $keep): void
    {
        $files = glob($directory . '/*.sql.gz') ?: [];
        rsort($files);
        array_map('unlink', array_slice($files, $keep));
    }
}
