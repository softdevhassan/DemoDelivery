<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingService
{
    private const CACHE_KEY = 'app_settings';

    /**
     * Determine whether the application is running in local Desktop / Offline mode vs Web hosting (e.g. Hostinger, Laragon web, cPanel).
     */
    public static function isDesktopMode(): bool
    {
        // 1. Explicit desktop environment variable passed by Tauri launcher or desktop .env
        $envDesktop = getenv('DEMODELLIVERY_DESKTOP_MODE') ?: env('DEMODELLIVERY_DESKTOP_MODE') ?: getenv('DEMODELLIVERY_DESKTOP_MODE') ?: env('DEMODELLIVERY_DESKTOP_MODE');
        if ($envDesktop === '1' || $envDesktop === true || $envDesktop === 'true') {
            return true;
        }

        // 2. Custom User-Agent, header, query parameter, or active session from desktop app
        $userAgent = (string) request()->userAgent();
        if (str_contains($userAgent, 'DemoDeliveryDesktop') || str_contains($userAgent, 'DemoDeliveryDesktop') || str_contains($userAgent, 'Tauri') || request()->header('X-Desktop-Mode') === '1' || request()->query('desktop') === '1' || session('demodelivery_desktop_mode') === true || session('asad_desktop_mode') === true) {
            session(['demodelivery_desktop_mode' => true]);
            return true;
        }

        // 3. For automated unit tests
        if (app()->runningUnitTests() && ! config('app.simulate_web_mode')) {
            return true;
        }

        // 4. Default: false for all Web browsers (Chrome, Edge, Laragon, Hostinger, cPanel)
        return false;
    }

    /**
     * Parse installer configuration safely (handles raw text files and unescaped Windows backslashes in JSON).
     *
     * @return array<string, mixed>|null
     */
    public static function parseInstallConfig(): ?array
    {
        $candidateFiles = app()->runningUnitTests()
            ? array_filter([
                storage_path('install_backup_dir.txt'),
                storage_path('install_config.json'),
                base_path('install_backup_dir.txt'),
                base_path('install_config.json'),
            ])
            : array_filter([
                storage_path('install_backup_dir.txt'),
                storage_path('install_config.json'),
                base_path('install_backup_dir.txt'),
                base_path('install_config.json'),
                getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA') . '/Demo Delivery Logistics/_up_/storage/install_backup_dir.txt' : null,
                getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA') . '/Demo Delivery Logistics/_up_/storage/install_config.json' : null,
                getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA') . '/Demo Delivery Logistics/install_config.json' : null,
                getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA') . '/DemoDeliveryData/install_config.json' : null,
                getenv('APPDATA') ? getenv('APPDATA') . '/com.demodelivery.app/install_config.json' : null,
            ]);

        foreach ($candidateFiles as $file) {
            if (! file_exists($file)) {
                continue;
            }

            $raw = @file_get_contents($file);
            if (! $raw || trim($raw) === '') {
                continue;
            }

            // Plain text path file check
            if (str_ends_with($file, '.txt')) {
                $trimmed = trim($raw);
                if ($trimmed !== '') {
                    return [
                        'backup_directory_path' => $trimmed,
                        'backup_primary' => $trimmed,
                        'backup_retention_copies' => 10,
                    ];
                }
            }

            // 1. Standard json_decode
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && (! empty($decoded['backup_directory_path']) || ! empty($decoded['backup_primary']))) {
                return $decoded;
            }

            // 2. Fix unescaped Windows backslashes inside JSON strings
            $sanitized = preg_replace_callback('/"([^"\\\\]*(?:\\\\.[^"\\\\]*)*)"/', function ($matches) {
                return '"' . preg_replace('/\\\\(?!["\\\\\/bfnrtu]|u[0-9a-fA-F]{4})/', '\\\\\\\\', $matches[1]) . '"';
            }, $raw);
            $decoded = json_decode($sanitized, true);
            if (is_array($decoded) && (! empty($decoded['backup_directory_path']) || ! empty($decoded['backup_primary']))) {
                return $decoded;
            }

            // 3. Robust regex fallback
            $extracted = [];
            if (preg_match('/["\']?(?:backup_directory_path|backup_primary)["\']?\s*[:=]\s*["\']?([^"\',\r\n]+)["\']?/i', $raw, $m)) {
                $path = trim($m[1]);
                $extracted['backup_directory_path'] = $path;
                $extracted['backup_primary'] = $path;
            }
            if (preg_match('/["\']?backup_retention_copies["\']?\s*[:=]\s*["\']?(\d+)["\']?/i', $raw, $m)) {
                $extracted['backup_retention_copies'] = (int) $m[1];
            }

            if (! empty($extracted['backup_directory_path'])) {
                return $extracted;
            }
        }

        return null;
    }

    /**
     * Default application settings.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        $installerConfig = self::parseInstallConfig();
        $installerBackupDir = $installerConfig['backup_directory_path'] ?? $installerConfig['backup_primary'] ?? null;
        $backupDir = (! empty($installerBackupDir) && is_string($installerBackupDir) && trim($installerBackupDir) !== '')
            ? trim($installerBackupDir)
            : storage_path('app/backups');

        $retention = isset($installerConfig['backup_retention_copies']) ? (int) $installerConfig['backup_retention_copies'] : 10;

        return [
            'brand_name' => 'Demo Delivery',
            'company_name' => 'Demo Delivery Logistics',
            'ceo_name' => 'Demo Administrator',
            'co_owner_name' => 'Demo Operations',
            'sender_city' => 'Lahore',
            'receiver_city' => 'Gujranwala',
            'city' => 'Gujranwala',
            'office_address' => 'Demo Office, Main Commercial Road',
            'lahore_address' => 'Demo Cargo Hub, Lahore',
            'local_phone' => '0300-0000000, 0311-0000000',
            'phone' => '0300-0000000, 0311-0000000',
            'contact_numbers' => '03000000000, 03110000000',
            'phone_1' => '0300-0000000',
            'phone_2' => '0311-0000000',
            'phone_3' => '0322-0000000',
            'lahore_phone' => '0300-0000000, 0311-0000000',
            'email' => 'info@demodelivery.test',
            'default_accent' => '#3B82F6',
            'default_labour_cost' => '150.00',
            'default_local_delivery_cost' => '50.00',
            'receipt_footer_notes' => 'Goods once delivered and signed cannot be claimed. Please verify package counts at delivery.',
            'company_logo' => null,
            'backup_directory_path' => $backupDir,
            'backup_retention_copies' => $retention,
        ];
    }

    /**
     * Retrieve all settings merged with defaults.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            $defaults = self::defaults();
            try {
                $dbSettings = Setting::pluck('value', 'key')->toArray();
                $merged = array_merge($defaults, $dbSettings);

                // If installer config specified a custom directory, ensure it is synchronized with settings table
                $currentBackupDir = (string) ($merged['backup_directory_path'] ?? '');
                $installerDir = (string) ($defaults['backup_directory_path'] ?? '');

                if (! empty($installerDir) && $installerDir !== storage_path('app/backups') && ! str_contains($installerDir, '_up_')) {
                    if ($currentBackupDir !== $installerDir) {
                        $merged['backup_directory_path'] = $installerDir;
                        try {
                            Setting::updateOrCreate(
                                ['key' => 'backup_directory_path'],
                                ['value' => $installerDir]
                            );
                        } catch (\Throwable) {
                            // ignore
                        }
                    }
                }

                return $merged;
            } catch (\Throwable) {
                return $defaults;
            }
        });
    }

    /**
     * Retrieve a specific setting value.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        return $all[$key] ?? $default ?? (self::defaults()[$key] ?? null);
    }

    /**
     * Save or update a single setting.
     */
    public static function set(string $key, mixed $value): void
    {
        $stringValue = $value !== null && is_scalar($value) ? (string) $value : ($value === null ? null : json_encode($value));
        Setting::updateOrCreate(
            ['key' => $key],
            ['value' => $stringValue]
        );
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Save multiple settings at once.
     *
     * @param array<string, mixed> $data
     */
    public static function setMany(array $data): void
    {
        foreach ($data as $key => $value) {
            Setting::updateOrCreate(
                ['key' => (string) $key],
                ['value' => is_scalar($value) || $value === null ? (string) $value : json_encode($value)]
            );
        }
        Cache::forget(self::CACHE_KEY);
    }
}

