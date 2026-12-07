<?php

namespace App\Services;

use App\Models\StoreSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Portable JSON database snapshot backup and transactional restore manager.
 */
class BackupService
{
    private const EXCLUDED_TABLES = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'failed_jobs', 'job_batches'];

    public function directory(): string
    {
        $dir = storage_path('app/backups');
        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        return $dir;
    }

    /**
     * @return list<array{name: string, size_kb: float, created_at: string}>
     */
    public function listBackups(): array
    {
        $files = File::files($this->directory());
        $list = [];

        foreach ($files as $file) {
            if ($file->getExtension() !== 'json') {
                continue;
            }
            $list[] = [
                'name' => $file->getFilename(),
                'size_kb' => round($file->getSize() / 1024, 1),
                'created_at' => date('d M Y, h:i A', $file->getMTime()),
                'mtime' => $file->getMTime(),
            ];
        }

        usort($list, fn (array $a, array $b): int => $b['mtime'] <=> $a['mtime']);

        return array_map(fn (array $row): array => [
            'name' => $row['name'],
            'size_kb' => $row['size_kb'],
            'created_at' => $row['created_at'],
        ], $list);
    }

    public function createBackup(): string
    {
        $tables = [];
        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            if (in_array($table, self::EXCLUDED_TABLES, true)) {
                continue;
            }
            try {
                $rows = DB::table($table)->get()->map(fn (object $r): array => (array) $r)->all();
                $tables[$table] = $rows;
            } catch (\Throwable) {
                continue;
            }
        }

        $filename = 'deshibazar-backup-'.now()->format('Ymd-His').'.json';
        $payload = json_encode([
            'format' => 'deshibazar-backup-v1',
            'app' => config('app.name', 'DeshiBazar'),
            'created_at' => now()->toIso8601String(),
            'tables' => $tables,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        if ($payload === false) {
            throw new RuntimeException('Failed to encode backup snapshot.');
        }

        File::put($this->directory().DIRECTORY_SEPARATOR.$filename, $payload);

        return $filename;
    }

    /**
     * @return array<string, int>
     */
    public function restoreFromFile(string $absolutePath): array
    {
        if (! File::exists($absolutePath)) {
            throw new RuntimeException('Backup file not found.');
        }

        $decoded = json_decode((string) File::get($absolutePath), true);
        if (! is_array($decoded) || ($decoded['format'] ?? '') !== 'deshibazar-backup-v1' || ! is_array($decoded['tables'] ?? null)) {
            throw new RuntimeException('Invalid or unsupported DeshiBazar backup file format.');
        }

        $restoredCounts = [];
        Schema::disableForeignKeyConstraints();

        try {
            foreach ($decoded['tables'] as $table => $rows) {
                if (! is_string($table) || in_array($table, self::EXCLUDED_TABLES, true) || ! Schema::hasTable($table)) {
                    continue;
                }
                if (! is_array($rows)) {
                    continue;
                }

                DB::table($table)->delete();
                foreach (array_chunk($rows, 200) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
                $restoredCounts[$table] = count($rows);
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        StoreSetting::flushCache();

        return $restoredCounts;
    }

    public function resolveSafePath(string $filename): ?string
    {
        $base = basename($filename);
        if (! preg_match('/^deshibazar-backup-[A-Za-z0-9_.-]+\.json$/', $base)) {
            return null;
        }

        $path = $this->directory().DIRECTORY_SEPARATOR.$base;

        return File::exists($path) ? $path : null;
    }

    public function deleteBackup(string $filename): bool
    {
        $path = $this->resolveSafePath($filename);
        if (! $path) {
            return false;
        }

        return File::delete($path);
    }
}
