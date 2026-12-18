<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;

/**
 * Creates, lists, prunes and restores full application backups.
 *
 * A backup zip contains:
 *  - database.sql   portable pure-PHP SQL dump (SQLite + MySQL)
 *  - .env           application environment (APP_KEY, DB credentials…)
 *  - public/…       everything under storage/app/public (avatars, uploads)
 *  - backup-info.json  metadata about the backup
 *
 * Backups contain credentials — they must be kept private.
 */
class BackupService
{
    public function directory(): string
    {
        $dir = config('backup.path') ?: storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    /**
     * Create a new backup zip and prune old ones.
     *
     * @return array{filename: string, path: string, size: int}
     */
    public function create(): array
    {
        $dir = $this->directory();
        $filename = $this->freshFilename($dir);
        $path = $dir.DIRECTORY_SEPARATOR.$filename;

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Could not create backup file: {$path}");
        }

        $zip->addFromString('database.sql', $this->dumpDatabase());

        $envPath = base_path('.env');
        if (File::exists($envPath)) {
            $zip->addFromString('.env', File::get($envPath));
        }

        $publicDir = storage_path('app/public');
        $fileCount = 0;
        if (File::isDirectory($publicDir)) {
            foreach (File::allFiles($publicDir) as $file) {
                $relative = str_replace('\\', '/', $file->getRelativePathname());
                $zip->addFile($file->getPathname(), 'public/'.$relative);
                $fileCount++;
            }
        }

        $zip->addFromString('backup-info.json', json_encode([
            'app' => config('app.name'),
            'created_at' => now()->toIso8601String(),
            'db_driver' => DB::connection()->getDriverName(),
            'public_files' => $fileCount,
            'tables' => $this->tableNames(),
        ], JSON_PRETTY_PRINT));

        $zip->close();

        $this->prune();

        return [
            'filename' => $filename,
            'path' => $path,
            'size' => File::size($path),
        ];
    }

    /**
     * All backups, newest first.
     *
     * @return array<int, array{filename: string, size: int, created_at: int}>
     */
    public function list(): array
    {
        $backups = [];

        foreach (File::glob($this->directory().DIRECTORY_SEPARATOR.'backup-*.zip') ?: [] as $file) {
            $backups[] = [
                'filename' => basename($file),
                'size' => File::size($file),
                'created_at' => File::lastModified($file),
            ];
        }

        usort($backups, fn ($a, $b) => strcmp($b['filename'], $a['filename']));

        return $backups;
    }

    /**
     * Delete all but the newest $keep backups. Returns how many were removed.
     */
    public function prune(?int $keep = null): int
    {
        $keep ??= (int) config('backup.keep', 7);
        $removed = 0;

        foreach (array_slice($this->list(), max($keep, 0)) as $old) {
            if (File::delete($this->directory().DIRECTORY_SEPARATOR.$old['filename'])) {
                $removed++;
            }
        }

        return $removed;
    }

    public function delete(string $filename): bool
    {
        return File::delete($this->pathFor($filename));
    }

    /**
     * Absolute path for a backup filename, with traversal protection.
     */
    public function pathFor(string $filename): string
    {
        $base = basename($filename);

        if ($base !== $filename || ! preg_match('/^backup-[\w.\-]+\.zip$/', $base)) {
            throw new RuntimeException('Invalid backup filename.');
        }

        $path = $this->directory().DIRECTORY_SEPARATOR.$base;

        if (! File::exists($path)) {
            throw new RuntimeException("Backup not found: {$base}");
        }

        return $path;
    }

    /**
     * Restore a backup: database from database.sql, public files back to
     * storage/app/public, and .env only when $forceEnv is true.
     * DESTRUCTIVE — replaces current data.
     */
    public function restore(string $filename, bool $forceEnv = false): void
    {
        $path = $this->pathFor($filename);

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException("Could not open backup: {$filename}");
        }

        $sql = $zip->getFromName('database.sql');
        if ($sql === false) {
            $zip->close();
            throw new RuntimeException('Backup does not contain database.sql — cannot restore.');
        }

        $this->restoreDatabase($sql);

        // Public files (avatars etc.)
        $publicDir = storage_path('app/public');
        File::ensureDirectoryExists($publicDir);
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_starts_with($name, 'public/') && ! str_ends_with($name, '/')) {
                $target = $publicDir.DIRECTORY_SEPARATOR.substr($name, strlen('public/'));
                File::ensureDirectoryExists(dirname($target));
                File::put($target, $zip->getFromIndex($i));
            }
        }

        if ($forceEnv) {
            $env = $zip->getFromName('.env');
            if ($env !== false) {
                File::put(base_path('.env'), $env);
            }
        }

        $zip->close();
    }

    /*
    |--------------------------------------------------------------------------
    | SQL dump (pure PHP — works on SQLite and MySQL)
    |--------------------------------------------------------------------------
    */

    public function dumpDatabase(): string
    {
        $driver = DB::connection()->getDriverName();
        $pdo = DB::connection()->getPdo();
        $tables = $this->tableNames();

        $out = "-- Billing Software database backup\n";
        $out .= '-- Created: '.now()->toIso8601String()."\n";
        $out .= "-- Driver: {$driver}\n\n";

        if ($driver === 'mysql') {
            $out .= "SET FOREIGN_KEY_CHECKS=0;\n\n";
        } elseif ($driver === 'sqlite') {
            $out .= "PRAGMA foreign_keys=OFF;\n\n";
        }

        foreach ($tables as $table) {
            $out .= $this->createStatement($table)."\n\n";
            $out .= $this->insertStatements($table, $pdo);
        }

        if ($driver === 'sqlite') {
            // Secondary indexes / triggers (table SQL already covers PKs/uniques)
            $extras = DB::select(
                "SELECT sql FROM sqlite_master WHERE type IN ('index','trigger') AND sql IS NOT NULL ORDER BY name"
            );
            foreach ($extras as $extra) {
                $out .= $extra->sql.";\n";
            }
            $out .= "\nPRAGMA foreign_keys=ON;\n";
        } elseif ($driver === 'mysql') {
            $out .= "SET FOREIGN_KEY_CHECKS=1;\n";
        }

        return $out;
    }

    /** @return string[] */
    public function tableNames(): array
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $rows = DB::select(
                "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
            );

            return array_map(fn ($r) => $r->name, $rows);
        }

        if ($driver === 'mysql') {
            $rows = DB::select('SHOW TABLES');
            $key = 'Tables_in_'.DB::connection()->getDatabaseName();

            return array_map(fn ($r) => $r->{$key}, $rows);
        }

        throw new RuntimeException("Backup dump does not support driver [{$driver}].");
    }

    private function createStatement(string $table): string
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $row = DB::selectOne(
                "SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?",
                [$table]
            );
            $create = rtrim($row->sql, ';');
        } else {
            $row = DB::selectOne("SHOW CREATE TABLE `{$table}`");
            $create = rtrim($row->{'Create Table'}, ';');
        }

        return "DROP TABLE IF EXISTS `{$table}`;\n{$create};";
    }

    private function insertStatements(string $table, \PDO $pdo): string
    {
        $out = '';
        $columns = null;
        $batch = [];

        $flush = function () use (&$out, &$batch, $table, &$columns) {
            if ($batch === []) {
                return;
            }
            $cols = implode(', ', array_map(fn ($c) => "`{$c}`", $columns));
            $out .= "INSERT INTO `{$table}` ({$cols}) VALUES\n".implode(",\n", $batch).";\n";
            $batch = [];
        };

        foreach (DB::table($table)->cursor() as $row) {
            $data = (array) $row;
            $columns ??= array_keys($data);

            $values = [];
            foreach ($columns as $column) {
                $values[] = $this->quoteValue($data[$column] ?? null, $pdo);
            }
            $batch[] = '('.implode(', ', $values).')';

            if (count($batch) >= 200) {
                $flush();
            }
        }
        $flush();

        return $out === '' ? '' : $out."\n";
    }

    private function quoteValue(mixed $value, \PDO $pdo): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return $pdo->quote((string) $value);
    }

    /*
    |--------------------------------------------------------------------------
    | Restore helpers
    |--------------------------------------------------------------------------
    */

    private function restoreDatabase(string $sql): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys=OFF');
            // foreign_keys=OFF is a no-op inside a transaction (e.g. tests);
            // deferring checks to commit keeps restores safe there too.
            DB::statement('PRAGMA defer_foreign_keys=ON');
        } elseif ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }

        try {
            foreach ($this->splitStatements($sql) as $statement) {
                DB::unprepared($statement);
            }
        } finally {
            if ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys=ON');
            } elseif ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        }
    }

    /**
     * Split a SQL dump into statements. Quote-aware: semicolons inside
     * single-quoted strings (with '' doubling or \' escaping) do not
     * split, and -- / /* *\/ comments are skipped.
     *
     * @return string[]
     */
    public function splitStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $inQuote = false;
        $len = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = $i + 1 < $len ? $sql[$i + 1] : '';

            if ($inQuote) {
                $current .= $ch;
                if ($ch === '\\' && $next !== '') {
                    $current .= $next;
                    $i++;
                } elseif ($ch === "'") {
                    if ($next === "'") {
                        $current .= $next;
                        $i++;
                    } else {
                        $inQuote = false;
                    }
                }
                continue;
            }

            // Line comment: -- ... \n
            if ($ch === '-' && $next === '-') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }

            // Block comment: /* ... */
            if ($ch === '/' && $next === '*') {
                $i += 2;
                while ($i + 1 < $len && ! ($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                    $i++;
                }
                $i++;
                continue;
            }

            if ($ch === "'") {
                $inQuote = true;
                $current .= $ch;
                continue;
            }

            if ($ch === ';') {
                $statement = trim($current);
                if ($statement !== '') {
                    $statements[] = $statement;
                }
                $current = '';
                continue;
            }

            $current .= $ch;
        }

        $statement = trim($current);
        if ($statement !== '') {
            $statements[] = $statement;
        }

        return $statements;
    }

    private function freshFilename(string $dir): string
    {
        // Microsecond suffix keeps lexicographic order == chronological
        // order, so retention pruning is correct within the same second.
        $base = 'backup-'.now()->format('Ymd-His-u');
        $filename = $base.'.zip';
        $suffix = 2;

        while (File::exists($dir.DIRECTORY_SEPARATOR.$filename)) {
            $filename = $base.'-'.$suffix.'.zip';
            $suffix++;
        }

        return $filename;
    }
}
