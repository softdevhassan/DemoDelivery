<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\BackupService;
use App\Services\QrCodeService;
use App\Services\SettingService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class AutomatedBackupAndOfflineDesktopTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private BackupService $backupService;
    private string $customTestBackupDir;

    protected function setUp(): void
    {
        parent::setUp();

        @unlink(storage_path('install_backup_dir.txt'));
        @unlink(storage_path('install_config.json'));
        @unlink(base_path('install_backup_dir.txt'));
        @unlink(base_path('install_config.json'));
        \Illuminate\Support\Facades\Cache::forget('app_settings');

        SettingService::set('backup_directory_path', storage_path('app/backups'));
        SettingService::set('backup_retention_copies', 10);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'Active',
        ]);

        $this->backupService = app(BackupService::class);
        $this->customTestBackupDir = storage_path('framework/testing/test_backups_' . uniqid());
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('install_backup_dir.txt'));
        @unlink(storage_path('install_config.json'));
        @unlink(base_path('install_backup_dir.txt'));
        @unlink(base_path('install_config.json'));
        \Illuminate\Support\Facades\Cache::forget('app_settings');

        // Clean up any test directory created
        if (File::exists($this->customTestBackupDir)) {
            File::deleteDirectory($this->customTestBackupDir);
        }

        // Clean default backup directory of test artifacts
        $defaultDir = storage_path('app/backups');
        if (File::exists($defaultDir)) {
            foreach (File::files($defaultDir) as $file) {
                if (str_starts_with($file->getFilename(), 'backup_') || str_starts_with($file->getFilename(), 'test_')) {
                    File::delete($file->getRealPath());
                }
            }
        }

        parent::tearDown();
    }

    /**
     * Test SettingService defaults contain backup directory and retention settings.
     */
    public function test_setting_service_defaults_contain_backup_directory_and_retention(): void
    {
        $defaults = SettingService::defaults();

        $this->assertArrayHasKey('backup_directory_path', $defaults);
        $this->assertSame(storage_path('app/backups'), $defaults['backup_directory_path']);

        $this->assertArrayHasKey('backup_retention_copies', $defaults);
        $this->assertSame(10, $defaults['backup_retention_copies']);

        $this->assertSame(storage_path('app/backups'), SettingService::get('backup_directory_path'));
        $this->assertEquals(10, SettingService::get('backup_retention_copies'));
    }

    /**
     * Test BackupService dynamically reads configured backup directory and ensures it exists.
     */
    public function test_backup_service_uses_dynamic_setting_directory_and_creates_folder(): void
    {
        $this->assertFileDoesNotExist($this->customTestBackupDir);

        SettingService::set('backup_directory_path', $this->customTestBackupDir);

        $resolved = $this->backupService->getStoragePath();

        $this->assertSame($this->customTestBackupDir, $resolved);
        $this->assertDirectoryExists($this->customTestBackupDir);

        // Reset to default
        SettingService::set('backup_directory_path', storage_path('app/backups'));
    }

    /**
     * Test BackupService::pruneBackups retains only maxRetention latest copies and deletes older ones.
     */
    public function test_backup_service_prune_backups_retains_latest_copies_and_deletes_excess(): void
    {
        SettingService::set('backup_directory_path', $this->customTestBackupDir);
        File::ensureDirectoryExists($this->customTestBackupDir);

        // Create 15 dummy .zip backup files with staggered timestamps
        $createdFiles = [];
        for ($i = 1; $i <= 15; $i++) {
            $filename = sprintf('backup_db_2026-11-01_%02d0000.zip', $i);
            $fullPath = $this->customTestBackupDir . DIRECTORY_SEPARATOR . $filename;

            $zip = new ZipArchive();
            $zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            $zip->addFromString('database.sql', "-- Dummy dump {$i}");
            $zip->close();

            // Set modification time (file 1 is oldest, file 15 is newest)
            touch($fullPath, time() - ((16 - $i) * 60));
            $createdFiles[] = $filename;
        }

        $allZips = File::files($this->customTestBackupDir);
        $this->assertCount(15, $allZips);

        // Prune keeping 10 copies
        $prunedCount = $this->backupService->pruneBackups(10);

        $this->assertSame(5, $prunedCount);

        $remainingFiles = File::files($this->customTestBackupDir);
        $this->assertCount(10, $remainingFiles);

        // Oldest 5 files (index 0 to 4: file 1 through 5) must be deleted
        for ($i = 1; $i <= 5; $i++) {
            $deletedFile = sprintf('backup_db_2026-11-01_%02d0000.zip', $i);
            $this->assertFileDoesNotExist($this->customTestBackupDir . DIRECTORY_SEPARATOR . $deletedFile);
        }

        // Newest 10 files (file 6 through 15) must still exist
        for ($i = 6; $i <= 15; $i++) {
            $keptFile = sprintf('backup_db_2026-11-01_%02d0000.zip', $i);
            $this->assertFileExists($this->customTestBackupDir . DIRECTORY_SEPARATOR . $keptFile);
        }

        // Reset to default
        SettingService::set('backup_directory_path', storage_path('app/backups'));
    }

    /**
     * Test AutomatedBackupCommand generates backup, prunes archives, and outputs info.
     */
    public function test_artisan_automated_backup_command_executes_backup_and_pruning(): void
    {
        SettingService::set('backup_directory_path', $this->customTestBackupDir);
        SettingService::set('backup_retention_copies', 5);
        File::ensureDirectoryExists($this->customTestBackupDir);

        // Create 6 dummy zips so that taking 1 new backup triggers pruning
        for ($i = 1; $i <= 6; $i++) {
            $filename = sprintf('backup_db_seed_%02d.zip', $i);
            $fullPath = $this->customTestBackupDir . DIRECTORY_SEPARATOR . $filename;
            $zip = new ZipArchive();
            $zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            $zip->addFromString('database.sql', "-- Seed {$i}");
            $zip->close();
            touch($fullPath, time() - ((10 - $i) * 100));
        }

        $exitCode = Artisan::call('app:automated-backup');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Starting automated backup routine', $output);
        $this->assertStringContainsString('Backup created successfully', $output);
        $this->assertStringContainsString('Pruned', $output);
        $this->assertStringContainsString('Automated backup and retention pruning finished successfully', $output);

        // Exactly 5 archives should remain
        $remainingZips = File::files($this->customTestBackupDir);
        $this->assertCount(5, $remainingZips);

        // Reset to default
        SettingService::set('backup_directory_path', storage_path('app/backups'));
        SettingService::set('backup_retention_copies', 10);
    }

    /**
     * Test console schedule has app:automated-backup scheduled every ten minutes.
     */
    public function test_console_schedule_registers_automated_backup_every_ten_minutes(): void
    {
        $schedule = app(Schedule::class);
        $events = collect($schedule->events());

        $backupEvent = $events->first(function ($event) {
            return str_contains((string) $event->command, 'app:automated-backup');
        });

        $this->assertNotNull($backupEvent, 'Schedule event for app:automated-backup was not found in console schedule.');
        $this->assertSame('*/10 * * * *', $backupEvent->expression);
    }

    /**
     * Test pure PHP QrCodeService generates offline SVG with valid XML tags and zero network calls.
     */
    public function test_qr_code_service_generates_offline_svg_without_network_calls(): void
    {
        $url = 'http://192.168.100.59:8000';
        $svg = QrCodeService::generateSvg($url, 200);

        $this->assertNotEmpty($svg);
        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringEndsWith('</svg>', $svg);
        $this->assertStringContainsString('xmlns="http://www.w3.org/2000/svg"', $svg);
        $this->assertStringContainsString('<rect', $svg);
        $this->assertStringContainsString('<path', $svg);
        $this->assertStringContainsString('role="img"', $svg);
        $this->assertStringContainsString('aria-label="QR Code for http://192.168.100.59:8000"', $svg);

        // Zero external references
        $this->assertStringNotContainsString('api.qrserver.com', $svg);
        $this->assertStringNotContainsString('googleapis.com', $svg);
        $this->assertStringNotContainsString('<image', $svg);
    }

    /**
     * Test Settings index computes local LAN IP, network URL, and passes SVG QR code.
     */
    public function test_settings_index_computes_network_url_and_passes_offline_qr_svg(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get(route('settings.index'));

        $response->assertOk();
        $response->assertViewHas('localNetworkUrl');
        $response->assertViewHas('qrSvg');

        $localNetworkUrl = $response->viewData('localNetworkUrl');
        $this->assertStringStartsWith('http://', $localNetworkUrl);
        $this->assertStringContainsString(':8000', $localNetworkUrl);

        $qrSvg = $response->viewData('qrSvg');
        $this->assertStringStartsWith('<svg', $qrSvg);
        $this->assertStringEndsWith('</svg>', $qrSvg);

        // Assert rendered view contents for Settings
        $response->assertSee('Desktop & Offline Backup Architecture', false);
        $response->assertSee('Automated Backups Directory Path');
        $response->assertSee('Backup Retention Limit (Maximum Copies Kept)');

        // Assert rendered view contents for Profile (where QR code & local network URL now live)
        $profileResponse = $this->get(route('profile'));
        $profileResponse->assertStatus(200);
        $profileResponse->assertSee('Local Wi-Fi Network & Mobile Access', false);
        $profileResponse->assertSee('Terminal Network Address');
        $profileResponse->assertSee('<svg', false);
        $profileResponse->assertDontSee('api.qrserver.com');
    }

    /**
     * Test Desktop Backup Directory on Settings and Wi-Fi QR Code on Profile are strictly hidden in Web Mode.
     */
    public function test_desktop_features_are_strictly_hidden_in_web_mode(): void
    {
        config(['app.simulate_web_mode' => true]);

        $this->actingAs($this->admin);

        $settingsResponse = $this->get(route('settings.index'));
        $settingsResponse->assertOk();
        $settingsResponse->assertDontSee('Desktop & Offline Backup Architecture');
        $settingsResponse->assertDontSee('Automated Backups Directory Path');

        $profileResponse = $this->get(route('profile'));
        $profileResponse->assertOk();
        $profileResponse->assertDontSee('Local Wi-Fi Network & Mobile Access');
        $profileResponse->assertDontSee('Terminal Network Address');

        config(['app.simulate_web_mode' => false]);
    }

    /**
     * Test SettingController validates and saves backup_directory_path and backup_retention_copies.
     */
    public function test_setting_controller_validates_and_saves_backup_path_and_retention_copies(): void
    {
        $this->actingAs($this->admin);

        File::ensureDirectoryExists($this->customTestBackupDir);

        // Valid update
        $response = $this->post(route('settings.update'), [
            'brand_name' => 'ASAD GOODS TRANSPORT CO.',
            'sender_city' => 'Lahore',
            'receiver_city' => 'Sargodha',
            'office_address' => 'General Bus Stand, Goods Transport Area, Sargodha',
            'local_phone' => '0300-7654321',
            'default_labour_cost' => '150.00',
            'default_local_delivery_cost' => '50.00',
            'backup_directory_path' => $this->customTestBackupDir,
            'backup_retention_copies' => 25,
        ]);

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');

        $this->assertSame($this->customTestBackupDir, SettingService::get('backup_directory_path'));
        $this->assertEquals(25, SettingService::get('backup_retention_copies'));

        // Invalid retention count: exceeding 50
        $invalidRes = $this->post(route('settings.update'), [
            'brand_name' => 'ASAD GOODS TRANSPORT CO.',
            'sender_city' => 'Lahore',
            'receiver_city' => 'Sargodha',
            'office_address' => 'General Bus Stand, Goods Transport Area, Sargodha',
            'local_phone' => '0300-7654321',
            'default_labour_cost' => '150.00',
            'default_local_delivery_cost' => '50.00',
            'backup_retention_copies' => 999,
        ]);

        $invalidRes->assertSessionHasErrors(['backup_retention_copies']);

        // Invalid retention count: 0 (below min 1)
        $invalidZeroRes = $this->post(route('settings.update'), [
            'brand_name' => 'ASAD GOODS TRANSPORT CO.',
            'sender_city' => 'Lahore',
            'receiver_city' => 'Sargodha',
            'office_address' => 'General Bus Stand, Goods Transport Area, Sargodha',
            'local_phone' => '0300-7654321',
            'default_labour_cost' => '150.00',
            'default_local_delivery_cost' => '50.00',
            'backup_retention_copies' => 0,
        ]);

        $invalidZeroRes->assertSessionHasErrors(['backup_retention_copies']);

        // Reset to default
        SettingService::set('backup_directory_path', storage_path('app/backups'));
        SettingService::set('backup_retention_copies', 10);
    }
}
