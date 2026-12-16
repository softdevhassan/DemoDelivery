<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $cashier;
    protected BackupService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(BackupService::class);

        $this->admin = User::factory()->create([
            'name' => 'Admin Manager',
            'email' => 'demo.manager@demodelivery.test',
            'role' => 'Admin',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);

        $this->cashier = User::factory()->create([
            'name' => 'Counter Cashier',
            'email' => 'cashier@demodelivery.test',
            'role' => 'Cashier',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);
    }

    protected function tearDown(): void
    {
        $storageDir = $this->service->getStoragePath();
        if (File::exists($storageDir)) {
            foreach (File::files($storageDir) as $file) {
                if (str_starts_with($file->getFilename(), 'backup_') || str_starts_with($file->getFilename(), 'test_')) {
                    File::delete($file->getRealPath());
                }
            }
        }

        parent::tearDown();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('backups.index'))->assertRedirect(route('login'));
        $this->post(route('backups.create'))->assertRedirect(route('login'));
        $this->get(route('backups.download', 'backup.zip'))->assertRedirect(route('login'));
        $this->delete(route('backups.destroy', 'backup.zip'))->assertRedirect(route('login'));
        $this->post(route('backups.upload'))->assertRedirect(route('login'));
        $this->post(route('backups.restore', 'backup.zip'))->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_access_any_backup_endpoint(): void
    {
        $this->actingAs($this->cashier);

        $this->get(route('backups.index'))->assertStatus(403);
        $this->post(route('backups.create'))->assertStatus(403);
        $this->get(route('backups.download', 'backup.zip'))->assertStatus(403);
        $this->delete(route('backups.destroy', 'backup.zip'))->assertStatus(403);

        $file = UploadedFile::fake()->create('fake.zip', 10);
        $this->post(route('backups.upload'), ['backup_file' => $file])->assertStatus(403);
        $this->post(route('backups.restore', 'backup.zip'))->assertStatus(403);
        $this->post(route('backups.upload-and-restore'), ['backup_file' => $file])->assertStatus(403);
    }

    public function test_admin_can_view_backups_dashboard_and_stats(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get(route('backups.index'));
        $response->assertStatus(200);
        $response->assertSee('Take Backup Now');
        $response->assertSee('Pure PHP Dumper');
        $response->assertSee('Upload Backup Archive');
    }

    public function test_admin_can_create_zip_backup_web_and_json(): void
    {
        $this->actingAs($this->admin);

        // Web trigger
        $res = $this->post(route('backups.create'));
        $res->assertRedirect(route('backups.index'));
        $res->assertSessionHas('success');

        $backups = $this->service->listBackups();
        $this->assertNotEmpty($backups);
        $latest = $backups[0];
        $this->assertSame('zip', $latest['extension']);

        // JSON trigger
        $jsonRes = $this->postJson(route('backups.create'));
        $jsonRes->assertStatus(200);
        $jsonRes->assertJsonPath('status', true);
        $jsonRes->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'filename',
                'size_bytes',
                'tables_count',
                'rows_count',
                'uploads_count',
            ],
        ]);
    }

    public function test_admin_can_download_and_delete_backup(): void
    {
        $this->actingAs($this->admin);

        $backup = $this->service->createBackup();
        $filename = $backup['filename'];

        // Download
        $dlRes = $this->get(route('backups.download', $filename));
        $dlRes->assertStatus(200);
        $this->assertSame('application/zip', $dlRes->headers->get('Content-Type'));

        // Delete via Web
        $delRes = $this->delete(route('backups.destroy', $filename));
        $delRes->assertRedirect(route('backups.index'));
        $delRes->assertSessionHas('success');

        $this->assertNull($this->service->getBackupPath($filename));
    }

    public function test_admin_can_upload_backup_archive(): void
    {
        $this->actingAs($this->admin);

        // Prepare dummy zip in temp
        $tempPath = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new ZipArchive();
        $zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('database.sql', "SELECT 1;\n");
        $zip->close();

        $uploadedFile = new UploadedFile(
            $tempPath,
            'external_vault_backup.zip',
            'application/zip',
            null,
            true
        );

        $res = $this->post(route('backups.upload'), [
            'backup_file' => $uploadedFile,
        ]);

        $res->assertRedirect(route('backups.index'));
        $res->assertSessionHas('success');

        $stored = $this->service->getBackupPath('external_vault_backup.zip');
        $this->assertNotNull($stored);
        $this->assertFileExists($stored);

        $this->service->deleteBackup('external_vault_backup.zip');
        @unlink($tempPath);
    }

    public function test_admin_can_restore_from_backup(): void
    {
        $this->actingAs($this->admin);

        // Prepare a test zip with dummy database.sql
        $storageDir = $this->service->getStoragePath();
        $testZip = 'test_feature_restore.zip';
        $fullPath = $storageDir . DIRECTORY_SEPARATOR . $testZip;

        $zip = new ZipArchive();
        $zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('database.sql', "-- Snapshot\nSELECT 1;\n");
        $zip->addFromString('uploads/feature_doc.txt', 'Feature Doc Content');
        $zip->close();

        $res = $this->post(route('backups.restore', $testZip));
        $res->assertRedirect(route('backups.index'));
        $res->assertSessionHas('success');

        $this->assertFileExists(public_path('uploads/feature_doc.txt'));
        File::delete(public_path('uploads/feature_doc.txt'));

        $this->service->deleteBackup($testZip);
    }
}
