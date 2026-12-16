<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\BackupService;
use App\Services\SettingService;
use Illuminate\Console\Command;
use Throwable;

class AutomatedBackupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:automated-backup {--force : Force execute backup routine}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create an automated system backup archive and prune older backups according to retention settings';

    /**
     * Execute the console command.
     */
    public function handle(BackupService $backupService): int
    {
        $this->info('[' . now()->toIso8601String() . '] Starting automated backup routine...');

        // Automatically sync configuration from NSIS installer if present
        $installerConfig = SettingService::parseInstallConfig();
        if ($installerConfig) {
            $configuredPath = $installerConfig['backup_directory_path'] ?? $installerConfig['backup_primary'] ?? null;
            if (! empty($configuredPath) && is_string($configuredPath) && trim($configuredPath) !== '') {
                $currentSetting = SettingService::get('backup_directory_path');
                if (empty($currentSetting) || $currentSetting === storage_path('app/backups') || str_contains((string) $currentSetting, '_up_')) {
                    SettingService::set('backup_directory_path', trim($configuredPath));
                    $this->info("Imported installer backup directory to settings: {$configuredPath}");
                }
            }

            $retentionCopies = $installerConfig['backup_retention_copies'] ?? null;
            if (! empty($retentionCopies)) {
                $currentRetention = SettingService::get('backup_retention_copies');
                if (empty($currentRetention)) {
                    SettingService::set('backup_retention_copies', (int) $retentionCopies);
                }
            }
        }

        // Determine interval threshold (default 5 minutes, or configured interval from installer/settings)
        $intervalMinutes = (int) SettingService::get('backup_interval_minutes', 5);
        if ($installerConfig && ! empty($installerConfig['backup_interval_value'])) {
            $unit = strtoupper((string) ($installerConfig['backup_interval_unit'] ?? 'MINUTES'));
            $val = max(1, (int) $installerConfig['backup_interval_value']);
            $intervalMinutes = match ($unit) {
                'HOURS' => $val * 60,
                'DAYS' => $val * 1440,
                default => $val,
            };
        }

        // Prevent duplicate automated backups within configured interval unless explicitly forced
        if (! $this->option('force') && $backupService->hasAutomatedBackupWithinMinutes($intervalMinutes)) {
            $this->info("An automated backup archive already exists within the last {$intervalMinutes} minutes. Skipping duplicate automated backup.");

            return self::SUCCESS;
        }

        try {
            $result = $backupService->createBackup(isAutomated: true);

            $this->info(sprintf(
                'Backup created successfully in [%s]: %s (%s, %d tables, %d rows, %d uploads)',
                $result['storage_dir'] ?? 'automated storage',
                $result['filename'],
                $result['size_formatted'],
                $result['tables_count'],
                $result['rows_count'],
                $result['uploads_count']
            ));

            $retentionLimit = (int) SettingService::get('backup_retention_copies', 10);
            $prunedCount = $backupService->pruneBackups($retentionLimit);

            if ($prunedCount > 0) {
                $this->info("Pruned {$prunedCount} older backup archive(s) (Retention policy: keep {$retentionLimit} latest copies).");
            } else {
                $this->line("Retention check completed: total archives within limit ({$retentionLimit}). Zero files pruned.");
            }

            $this->info('Automated backup and retention pruning finished successfully.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Automated backup failed: ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}
