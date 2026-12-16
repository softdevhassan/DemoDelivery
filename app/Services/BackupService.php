<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\SettingService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use PDO;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class BackupService
{
    /**
     * Backup storage directory path.
     */
    protected string $storagePath;

    public function __construct()
    {
        $this->resolveStoragePath();
        $this->ensureUploadsHtaccessExists();
    }

    /**
     * Resolve and ensure dynamic backup directory from settings.
     */
    public function resolveStoragePath(): string
    {
        return $this->getManualBackupPath();
    }

    /**
     * Directory dedicated strictly to manual, on-demand backups.
     */
    public function getManualBackupPath(): string
    {
        $dir = storage_path('app/backups/manual');
        File::ensureDirectoryExists($dir);
        $this->storagePath = $dir;

        return $dir;
    }

    /**
     * Check if a directory exists and is writable (Windows & OneDrive-safe probe).
     */
    public static function isDirectoryWritable(string $dir): bool
    {
        if (! is_dir($dir)) {
            return false;
        }

        $testFile = rtrim($dir, '\\/') . DIRECTORY_SEPARATOR . '.probe_write_' . bin2hex(random_bytes(4)) . '.tmp';
        $written = @file_put_contents($testFile, 'probe');
        if ($written !== false) {
            @unlink($testFile);
            return true;
        }

        return @is_writable($dir);
    }

    /**
     * Directory dedicated to automated background backups (reads user-configured path from Settings).
     */
    public function getAutomatedBackupPath(): string
    {
        $customPath = SettingService::get('backup_directory_path');
        if (! empty($customPath) && is_string($customPath) && trim($customPath) !== '' && trim($customPath) !== storage_path('app/backups') && ! str_contains($customPath, '_up_')) {
            $dir = trim($customPath);
            try {
                File::ensureDirectoryExists($dir);
                if (self::isDirectoryWritable($dir)) {
                    return $dir;
                }
            } catch (\Throwable) {
                // fallback below
            }
        }

        $installerConfig = SettingService::parseInstallConfig();
        if ($installerConfig) {
            $p = $installerConfig['backup_directory_path'] ?? $installerConfig['backup_primary'] ?? null;
            if (! empty($p) && is_string($p) && trim($p) !== '') {
                $dir = trim($p);
                try {
                    File::ensureDirectoryExists($dir);
                    if (self::isDirectoryWritable($dir)) {
                        return $dir;
                    }
                } catch (\Throwable) {
                    // continue
                }
            }
        }

        $fallback = storage_path('app/backups/automated');
        File::ensureDirectoryExists($fallback);

        return $fallback;
    }

    /**
     * Get the directory where backups are stored.
     */
    public function getStoragePath(): string
    {
        return $this->getAutomatedBackupPath();
    }

    /**
     * Ensure public/uploads exists with strict script-execution denial in .htaccess.
     */
    public function ensureUploadsHtaccessExists(): void
    {
        $uploadsDir = public_path('uploads');
        if (! File::exists($uploadsDir)) {
            File::makeDirectory($uploadsDir, 0755, true, true);
        }

        $gitkeepPath = $uploadsDir . DIRECTORY_SEPARATOR . '.gitkeep';
        if (! File::exists($gitkeepPath)) {
            File::put($gitkeepPath, "\n");
        }

        $htaccessPath = $uploadsDir . DIRECTORY_SEPARATOR . '.htaccess';
        if (! File::exists($htaccessPath)) {
            $content = <<<'HTACCESS'
# Deny execution of PHP or script files in uploads
Options -ExecCGI -Indexes
<FilesMatch "(?i)\.(php[0-9]?|phtml|phar|pl|py|cgi|sh|bash|asp|aspx|jsp|exe|bat|cmd)$">
    <IfModule mod_authz_core.c>
        Require all denied
    </IfModule>
    <IfModule !mod_authz_core.c>
        Order allow,deny
        Deny from all
    </IfModule>
</FilesMatch>
<IfModule mod_php.c>
    php_flag engine off
</IfModule>

HTACCESS;

            try {
                File::put($htaccessPath, $content);
            } catch (\Throwable) {
                // Ignore transient file locks
            }
        }
    }

    /**
     * Create a complete backup ZIP containing database SQL dump, uploads folder, and manifest.json.
     * Uses pure PHP PDO queries and ZipArchive. Zero mysqldump dependency.
     *
     * @param bool $isAutomated Whether this is an automated background backup
     * @param string|null $destinationPath Optional explicit storage directory override
     * @return array<string, mixed>
     */
    public function createBackup(bool $isAutomated = false, ?string $destinationPath = null): array
    {
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $driver = $connection->getDriverName();
        $databaseName = (string) ($connection->getDatabaseName() ?? 'database');

        $timestamp = Carbon::now()->format('Y-m-d_His');
        $safeDb = preg_replace('/[^a-zA-Z0-9_]/', '_', basename($databaseName)) ?: 'db';

        // Automated backups go to the user-chosen folder; manual backups go to the manual folder
        $storageDir = $destinationPath ?: ($isAutomated ? $this->getAutomatedBackupPath() : $this->getManualBackupPath());
        File::ensureDirectoryExists($storageDir);

        // 1. Generate SQL dump into a temporary file
        $tempSqlPath = $storageDir . DIRECTORY_SEPARATOR . "temp_dump_{$safeDb}_{$timestamp}_" . bin2hex(random_bytes(4)) . '.sql';
        $tables = $this->getTables();

        $handle = fopen($tempSqlPath, 'w');
        if (! $handle) {
            throw new \RuntimeException("Unable to open temporary backup file for writing: {$tempSqlPath}");
        }

        // Header
        fwrite($handle, "-- ==========================================================\n");
        fwrite($handle, "-- Demo Delivery Logistics & Delivery Management System\n");
        fwrite($handle, "-- Complete System Database Backup (Driver: {$driver})\n");
        fwrite($handle, "-- Database: `{$databaseName}`\n");
        fwrite($handle, "-- Type: " . ($isAutomated ? 'Automated Background Backup' : 'Manual Backup') . "\n");
        fwrite($handle, "-- Generated: " . Carbon::now()->toIso8601String() . "\n");
        fwrite($handle, "-- PHP Version: " . PHP_VERSION . "\n");
        fwrite($handle, "-- ==========================================================\n\n");

        if ($driver === 'sqlite') {
            fwrite($handle, "PRAGMA foreign_keys = OFF;\n");
            fwrite($handle, "BEGIN TRANSACTION;\n\n");
        } else {
            fwrite($handle, "SET NAMES utf8mb4;\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS = 0;\n");
            fwrite($handle, "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n");
            fwrite($handle, "SET AUTOCOMMIT = 0;\n");
            fwrite($handle, "START TRANSACTION;\n\n");
        }

        $totalRows = 0;

        foreach ($tables as $table) {
            fwrite($handle, "-- ----------------------------------------------------------\n");
            fwrite($handle, "-- Structure for table `{$table}`\n");
            fwrite($handle, "-- ----------------------------------------------------------\n");
            fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");

            $createTableStmt = $this->getCreateTableStatement($table);
            if ($createTableStmt) {
                fwrite($handle, $createTableStmt . ";\n\n");
            }

            $totalRows += $this->dumpTableData($handle, $pdo, $table);
        }

        fwrite($handle, "-- ----------------------------------------------------------\n");
        fwrite($handle, "-- End of backup\n");
        fwrite($handle, "-- ----------------------------------------------------------\n");

        if ($driver === 'sqlite') {
            fwrite($handle, "COMMIT;\n");
            fwrite($handle, "PRAGMA foreign_keys = ON;\n");
        } else {
            fwrite($handle, "COMMIT;\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS = 1;\n");
        }

        fclose($handle);

        // 2. Package database.sql, uploads/ folder, and manifest.json into ZIP archive
        $prefix = $isAutomated ? 'auto_backup' : 'backup_manual';
        $zipFilename = "{$prefix}_{$safeDb}_{$timestamp}.zip";
        $zipFullPath = $storageDir . DIRECTORY_SEPARATOR . $zipFilename;

        $zip = new ZipArchive();
        $zipOpenResult = $zip->open($zipFullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($zipOpenResult !== true) {
            @unlink($tempSqlPath);
            throw new \RuntimeException("Unable to create ZIP archive: {$zipFullPath} (Code: {$zipOpenResult})");
        }

        // Add database.sql
        $zip->addFile($tempSqlPath, 'database.sql');

        // Add uploads/ directory files (excluding system files like .gitkeep/.htaccess)
        $uploadsDir = public_path('uploads');
        $uploadedFilesCount = 0;
        if (File::isDirectory($uploadsDir)) {
            $files = File::allFiles($uploadsDir);
            foreach ($files as $file) {
                $filename = $file->getFilename();
                if (in_array($filename, ['.gitkeep', '.htaccess'], true) || str_starts_with($filename, '.')) {
                    continue;
                }

                $relativePath = $file->getRelativePathname();
                $zipEntryName = 'uploads/' . str_replace('\\', '/', $relativePath);
                $zip->addFile($file->getRealPath(), $zipEntryName);
                $uploadedFilesCount++;
            }
        }

        // Add manifest.json
        $manifest = [
            'app_name' => (string) config('app.name', 'Demo Delivery Logistics'),
            'version' => '1.0',
            'type' => $isAutomated ? 'automated' : 'manual',
            'created_at' => Carbon::now()->toIso8601String(),
            'database_driver' => $driver,
            'database_name' => $databaseName,
            'tables_count' => count($tables),
            'rows_count' => $totalRows,
            'uploaded_files_count' => $uploadedFilesCount,
            'php_version' => PHP_VERSION,
        ];
        $zip->addFromString('manifest.json', (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $zip->close();

        // Clean up temporary SQL dump
        @unlink($tempSqlPath);

        $fileSize = (int) filesize($zipFullPath);

        Log::info(($isAutomated ? 'Automated' : 'Manual') . " Backup ZIP created successfully: {$zipFilename} ({$fileSize} bytes in {$storageDir})");

        return [
            'success' => true,
            'filename' => $zipFilename,
            'path' => $zipFullPath,
            'storage_dir' => $storageDir,
            'is_automated' => $isAutomated,
            'size_bytes' => $fileSize,
            'size_formatted' => $this->formatBytes($fileSize),
            'tables_count' => count($tables),
            'rows_count' => $totalRows,
            'uploads_count' => $uploadedFilesCount,
            'created_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    /**
     * Check if an automated backup has already been generated within the last given minutes.
     */
    public function hasAutomatedBackupWithinMinutes(int $minutes = 60): bool
    {
        $autoDir = $this->getAutomatedBackupPath();
        if (! File::isDirectory($autoDir)) {
            return false;
        }

        $threshold = Carbon::now()->subMinutes($minutes)->timestamp;
        foreach (File::files($autoDir) as $file) {
            $name = $file->getFilename();
            if ((str_starts_with($name, 'auto_') || str_starts_with($name, 'automated_')) && $file->getMTime() >= $threshold && strtolower($file->getExtension()) === 'zip') {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if an automated backup has already been generated within the last given hours.
     */
    public function hasAutomatedBackupWithinHours(int $hours = 20): bool
    {
        return $this->hasAutomatedBackupWithinMinutes($hours * 60);
    }

    /**
     * List strictly manual backups (automated backups are never shown on the manual page).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listManualBackups(): array
    {
        $manualDir = $this->getManualBackupPath();
        $files = [];
        if (File::isDirectory($manualDir)) {
            foreach (File::files($manualDir) as $mf) {
                $files[] = $mf;
            }
        }

        // Also check root storage/app/backups: keep manual/uploaded ones, move strictly automated ones to auto dir
        $rootDir = storage_path('app/backups');
        if (File::isDirectory($rootDir)) {
            foreach (File::files($rootDir) as $rf) {
                $name = $rf->getFilename();
                if (str_starts_with($name, 'auto_') || str_starts_with($name, 'automated_')) {
                    $autoDir = $this->getAutomatedBackupPath();
                    File::ensureDirectoryExists($autoDir);
                    $targetPath = $autoDir . DIRECTORY_SEPARATOR . $name;
                    if (! File::exists($targetPath)) {
                        @rename($rf->getRealPath(), $targetPath);
                    }
                    continue;
                }
                $files[] = $rf;
            }
        }

        return $this->parseBackupFiles($files, excludeAutomated: false);
    }

    /**
     * List all available backup files sorted newest first (delegates to manual backups).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listBackups(): array
    {
        return $this->listManualBackups();
    }

    /**
     * Parse and inspect an array of backup SplFileInfo instances.
     *
     * @param array<\SplFileInfo> $files
     * @return array<int, array<string, mixed>>
     */
    protected function parseBackupFiles(array $files, bool $excludeAutomated = true): array
    {
        $backups = [];
        $seen = [];

        foreach ($files as $file) {
            $name = $file->getFilename();
            if (isset($seen[$name])) {
                continue;
            }

            $extension = strtolower($file->getExtension());
            if (! in_array($extension, ['zip', 'sql', 'gz', 'txt'], true)) {
                continue;
            }

            if ($excludeAutomated && (str_starts_with($name, 'auto_') || str_starts_with($name, 'automated_') || str_starts_with($name, 'backup_demodelivery_'))) {
                continue;
            }

            // A backup can disappear between directory enumeration and metadata lookup.
            $path = $file->getRealPath();
            $metadata = $path !== false ? @stat($path) : false;
            if ($metadata === false) {
                continue;
            }
            $seen[$name] = true;
            $sizeBytes = $metadata['size'];
            $mtime = $metadata['mtime'];
            $carbonDate = Carbon::createFromTimestamp($mtime);

            // Read manifest if it is a ZIP archive
            $manifest = null;
            if ($extension === 'zip') {
                $zip = new ZipArchive();
                if ($zip->open($path) === true) {
                    $manifestContent = $zip->getFromName('manifest.json');
                    if ($manifestContent !== false) {
                        $decoded = json_decode($manifestContent, true);
                        if (is_array($decoded)) {
                            if ($excludeAutomated && ($decoded['type'] ?? '') === 'automated') {
                                $zip->close();
                                continue;
                            }
                            $manifest = $decoded;
                        }
                    }
                    $zip->close();
                }
            }

            $backups[] = [
                'filename' => $name,
                'path' => $path,
                'size_bytes' => $sizeBytes,
                'size_formatted' => $this->formatBytes($sizeBytes),
                'extension' => $extension,
                'timestamp' => $mtime,
                'created_at' => $carbonDate->format('Y-m-d H:i:s'),
                'relative_time' => $carbonDate->diffForHumans(),
                'manifest' => $manifest,
            ];
        }

        // Sort descending by modification timestamp
        usort($backups, fn ($a, $b) => $b['timestamp'] <=> $a['timestamp']);

        return $backups;
    }

    /**
     * Prune older .zip backups keeping only the latest $maxRetention copies in the given directory.
     *
     * @param int $maxRetention Maximum number of latest .zip backups to retain.
     * @param string|null $dir Target directory to prune (defaults to automated backups path)
     * @return int Number of pruned backup files.
     */
    public function pruneBackups(int $maxRetention = 10, ?string $dir = null): int
    {
        $storageDir = $dir ?: $this->getAutomatedBackupPath();
        if (! File::isDirectory($storageDir)) {
            return 0;
        }

        $maxRetention = max(1, $maxRetention);
        $files = File::files($storageDir);
        $zipFiles = [];

        foreach ($files as $file) {
            if (strtolower($file->getExtension()) === 'zip') {
                $zipFiles[] = [
                    'path' => $file->getRealPath(),
                    'filename' => $file->getFilename(),
                    'mtime' => $file->getMTime(),
                ];
            }
        }

        if (count($zipFiles) <= $maxRetention) {
            return 0;
        }

        // Sort newest first
        usort($zipFiles, fn ($a, $b) => $b['mtime'] <=> $a['mtime']);

        // Prune older ones exceeding limit
        $pruned = 0;
        $filesToDelete = array_slice($zipFiles, $maxRetention);
        foreach ($filesToDelete as $item) {
            if (File::delete($item['path'])) {
                $pruned++;
            }
        }

        return $pruned;
    }

    /**
     * Get aggregate statistics about stored backups.
     *
     * @return array<string, mixed>
     */
    public function getStats(): array
    {
        $backups = $this->listBackups();
        $totalBytes = array_sum(array_column($backups, 'size_bytes'));
        $latest = ! empty($backups) ? $backups[0]['created_at'] : null;
        $storageDir = $this->getManualBackupPath();

        return [
            'total_count' => count($backups),
            'total_size_bytes' => $totalBytes,
            'total_size_formatted' => $this->formatBytes((int) $totalBytes),
            'latest_backup' => $latest,
            'storage_directory' => $storageDir,
            'database_name' => (string) (DB::connection()->getDatabaseName() ?? 'database'),
        ];
    }

    /**
     * Validate and retrieve absolute path to a backup file across manual & automated directories.
     * Guards against directory traversal attacks.
     */
    public function getBackupPath(string $filename): ?string
    {
        $clean = basename($filename);
        if ($clean !== $filename || empty($clean)) {
            return null;
        }

        $candidates = [
            $this->getManualBackupPath() . DIRECTORY_SEPARATOR . $clean,
            $this->getAutomatedBackupPath() . DIRECTORY_SEPARATOR . $clean,
            storage_path('app/backups') . DIRECTORY_SEPARATOR . $clean,
        ];

        foreach ($candidates as $candidate) {
            if (File::exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Download a backup file with appropriate Content-Type.
     */
    public function download(string $filename): BinaryFileResponse
    {
        $path = $this->getBackupPath($filename);
        if (! $path) {
            abort(404, 'Backup file not found.');
        }

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $contentType = match ($extension) {
            'zip' => 'application/zip',
            'gz' => 'application/x-gzip',
            'txt' => 'text/plain',
            default => 'application/sql',
        };

        return response()->download($path, $filename, [
            'Content-Type' => $contentType,
        ]);
    }

    /**
     * Delete an existing backup file.
     */
    public function deleteBackup(string $filename): bool
    {
        $path = $this->getBackupPath($filename);
        if (! $path) {
            return false;
        }

        return File::delete($path);
    }

    /**
     * Store an uploaded backup file (.zip, .sql, .gz).
     *
     * @return array<string, mixed>
     */
    public function uploadBackup(UploadedFile $file): array
    {
        $originalName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['zip', 'sql', 'gz'], true)) {
            throw new \InvalidArgumentException('Only .zip, .sql, and .sql.gz files are allowed.');
        }

        // Sanitize filename
        $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $originalName) ?: "backup.{$extension}";
        if (! str_ends_with($safeName, ".{$extension}")) {
            $safeName .= ".{$extension}";
        }

        $storageDir = $this->getManualBackupPath();

        // Avoid overwrite by timestamping if already exists
        if (File::exists($storageDir . DIRECTORY_SEPARATOR . $safeName)) {
            $safeName = pathinfo($safeName, PATHINFO_FILENAME) . '_' . time() . '.' . $extension;
        }

        $file->move($storageDir, $safeName);

        $path = $storageDir . DIRECTORY_SEPARATOR . $safeName;
        $size = filesize($path);

        return [
            'success' => true,
            'filename' => $safeName,
            'path' => $path,
            'size_bytes' => $size,
            'size_formatted' => $this->formatBytes((int) $size),
        ];
    }

    /**
     * Restore database (and uploaded files if ZIP) from an existing backup in storage.
     * Backwards-compatible with legacy .sql and .sql.gz files.
     *
     * @return array<string, mixed>
     */
    public function restoreBackup(string $filename): array
    {
        $path = $this->getBackupPath($filename);
        if (! $path) {
            throw new \InvalidArgumentException("Backup file '{$filename}' not found.");
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $sqlContent = '';
        $extractedUploadsCount = 0;

        if ($extension === 'zip') {
            $zip = new ZipArchive();
            if ($zip->open($path) !== true) {
                throw new \RuntimeException("Unable to open ZIP backup file: {$filename}");
            }

            // Extract SQL dump from database.sql or root .sql file
            $sqlContent = $zip->getFromName('database.sql');
            if ($sqlContent === false) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entryName = $zip->getNameIndex($i);
                    if (str_ends_with(strtolower($entryName), '.sql') && ! str_contains($entryName, '/')) {
                        $sqlContent = $zip->getFromIndex($i);
                        break;
                    }
                }
            }

            if ($sqlContent === false || trim((string) $sqlContent) === '') {
                $zip->close();
                throw new \RuntimeException("Backup ZIP archive does not contain a valid database.sql dump.");
            }

            // Restore uploads folder safely into public/uploads
            $uploadsTargetDir = public_path('uploads');
            if (! File::exists($uploadsTargetDir)) {
                File::makeDirectory($uploadsTargetDir, 0755, true, true);
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                $normalized = str_replace('\\', '/', $entryName);

                if (! str_starts_with($normalized, 'uploads/')) {
                    continue;
                }

                $subPath = substr($normalized, strlen('uploads/'));
                if ($subPath === '' || str_ends_with($subPath, '/')) {
                    continue;
                }

                // Prevent directory traversal attacks
                if (str_contains($subPath, '..') || str_starts_with($subPath, '/') || str_starts_with($subPath, '\\')) {
                    continue;
                }

                // Security check: strictly block dangerous script extensions
                if (preg_match('/\.(php[0-9]?|phtml|phar|pl|py|cgi|sh|bash|asp|aspx|jsp|exe|bat|cmd)$/i', $subPath)) {
                    Log::warning("Skipped restoring disallowed script file from backup: {$subPath}");
                    continue;
                }

                $destPath = $uploadsTargetDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $subPath);
                $destParent = dirname($destPath);
                if (! File::exists($destParent)) {
                    File::makeDirectory($destParent, 0755, true, true);
                }

                $stream = $zip->getStream($entryName);
                if ($stream !== false) {
                    file_put_contents($destPath, stream_get_contents($stream));
                    fclose($stream);
                    $extractedUploadsCount++;
                }
            }

            $zip->close();

            // Re-enforce uploads .htaccess security
            $this->ensureUploadsHtaccessExists();
        } elseif ($extension === 'gz') {
            if (! function_exists('gzdecode')) {
                throw new \RuntimeException('PHP zlib extension is required to decompress .gz backups.');
            }
            $raw = file_get_contents($path);
            if ($raw === false) {
                throw new \RuntimeException('Failed to read compressed backup file.');
            }
            $decoded = gzdecode($raw);
            if ($decoded === false) {
                throw new \RuntimeException('Failed to decompress .gz backup file.');
            }
            $sqlContent = $decoded;
        } else {
            $raw = file_get_contents($path);
            if ($raw === false) {
                throw new \RuntimeException('Failed to read backup file.');
            }
            $sqlContent = $raw;
        }

        if (trim((string) $sqlContent) === '') {
            throw new \RuntimeException('Backup SQL dump is empty.');
        }

        // Execute SQL commands with foreign key checks temporarily disabled
        $startTime = microtime(true);
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            // Strip nested transaction statements when inside an active test transaction
            if (DB::transactionLevel() > 0) {
                $sqlContent = (string) preg_replace('/^\s*(BEGIN TRANSACTION|COMMIT|PRAGMA foreign_keys\s*=\s*(OFF|ON))\s*;\s*$/im', '', (string) $sqlContent);
            }
            DB::statement('PRAGMA foreign_keys = OFF;');
            try {
                DB::unprepared($sqlContent);
            } finally {
                DB::statement('PRAGMA foreign_keys = ON;');
            }
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS = 0;');
            try {
                DB::unprepared($sqlContent);
            } finally {
                DB::statement('SET FOREIGN_KEY_CHECKS = 1;');
            }
        }

        $duration = round(microtime(true) - $startTime, 2);

        Log::info("Database restored successfully from {$filename} in {$duration}s ({$extractedUploadsCount} uploads restored).");

        return [
            'success' => true,
            'filename' => $filename,
            'duration_seconds' => $duration,
            'uploads_restored' => $extractedUploadsCount,
            'message' => "Database and files restored successfully in {$duration}s.",
        ];
    }

    /**
     * Upload a backup file and immediately execute restore.
     *
     * @return array<string, mixed>
     */
    public function uploadAndRestore(UploadedFile $file): array
    {
        $uploaded = $this->uploadBackup($file);
        $restored = $this->restoreBackup($uploaded['filename']);

        return array_merge($uploaded, $restored);
    }

    /**
     * Fetch list of all tables in the current database.
     *
     * @return array<int, string>
     */
    protected function getTables(): array
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            $rows = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
            $tables = [];
            foreach ($rows as $row) {
                $r = (array) $row;
                $tables[] = (string) ($r['name'] ?? reset($r));
            }
            return $tables;
        }

        $databaseName = $connection->getDatabaseName();
        $rows = DB::select('SHOW TABLES');
        $keyName = 'Tables_in_' . $databaseName;

        $tables = [];
        foreach ($rows as $row) {
            $rowArray = (array) $row;
            if (isset($rowArray[$keyName])) {
                $tables[] = (string) $rowArray[$keyName];
            } else {
                $firstVal = reset($rowArray);
                if ($firstVal !== false) {
                    $tables[] = (string) $firstVal;
                }
            }
        }

        return $tables;
    }

    /**
     * Get CREATE TABLE statement for a given table.
     */
    protected function getCreateTableStatement(string $table): ?string
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $result = DB::select("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?", [$table]);
            if (empty($result)) {
                return null;
            }
            $row = (array) $result[0];
            return $row['sql'] ?? null;
        }

        $result = DB::select("SHOW CREATE TABLE `{$table}`");
        if (empty($result)) {
            return null;
        }

        $row = (array) $result[0];
        return $row['Create Table'] ?? null;
    }

    /**
     * Dump table rows in chunks to file handle using pure PHP and PDO quoting.
     *
     * @param resource $handle
     */
    protected function dumpTableData($handle, PDO $pdo, string $table): int
    {
        $totalRows = DB::table($table)->count();
        if ($totalRows === 0) {
            return 0;
        }

        fwrite($handle, "-- ----------------------------------------------------------\n");
        fwrite($handle, "-- Data for table `{$table}` ({$totalRows} rows)\n");
        fwrite($handle, "-- ----------------------------------------------------------\n");

        $chunkSize = 250;
        $offset = 0;
        $writtenRows = 0;

        while ($offset < $totalRows) {
            $rows = DB::table($table)->offset($offset)->limit($chunkSize)->get();
            if ($rows->isEmpty()) {
                break;
            }

            $firstRow = (array) $rows->first();
            $columns = array_keys($firstRow);
            $escapedColumns = array_map(fn ($c) => "`{$c}`", $columns);
            $columnList = implode(', ', $escapedColumns);

            $valueLines = [];
            foreach ($rows as $row) {
                $rowArray = (array) $row;
                $rowValues = [];

                foreach ($columns as $column) {
                    $val = $rowArray[$column] ?? null;

                    if ($val === null) {
                        $rowValues[] = 'NULL';
                    } elseif (is_int($val) || is_float($val)) {
                        $rowValues[] = (string) $val;
                    } elseif (is_bool($val)) {
                        $rowValues[] = $val ? '1' : '0';
                    } else {
                        $rowValues[] = $pdo->quote((string) $val);
                    }
                }

                $valueLines[] = '(' . implode(', ', $rowValues) . ')';
                $writtenRows++;
            }

            if (! empty($valueLines)) {
                $sqlInsert = "INSERT INTO `{$table}` ({$columnList}) VALUES\n" . implode(",\n", $valueLines) . ";\n";
                fwrite($handle, $sqlInsert);
            }

            $offset += $chunkSize;
        }

        fwrite($handle, "\n");
        return $writtenRows;
    }

    /**
     * Format bytes to human readable format (KB, MB, GB).
     */
    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int) floor(log($bytes, 1024));
        $power = min($power, count($units) - 1);

        $value = $bytes / (1024 ** $power);

        return round($value, $precision) . ' ' . $units[$power];
    }
}
