<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class BackupServiceTest extends TestCase
{
    use RefreshDatabase;

    protected BackupService $service;
    protected string $storageDir;
    protected string $testUploadsDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(BackupService::class);
        $this->storageDir = $this->service->getStoragePath();
        $this->testUploadsDir = public_path('uploads');

        if (! File::exists($this->testUploadsDir)) {
            File::makeDirectory($this->testUploadsDir, 0755, true, true);
        }
    }

    protected function tearDown(): void
    {
        // Clean up any test backups created in storage
        if (File::exists($this->storageDir)) {
            foreach (File::files($this->storageDir) as $file) {
                if (str_starts_with($file->getFilename(), 'backup_') || str_starts_with($file->getFilename(), 'test_')) {
                    File::delete($file->getRealPath());
                }
            }
        }

        parent::tearDown();
    }

    public function test_ensure_uploads_htaccess_exists_and_secures_directory(): void
    {
        $this->service->ensureUploadsHtaccessExists();

        $htaccess = $this->testUploadsDir . DIRECTORY_SEPARATOR . '.htaccess';
        $gitkeep = $this->testUploadsDir . DIRECTORY_SEPARATOR . '.gitkeep';

        $this->assertFileExists($htaccess);
        $this->assertFileExists($gitkeep);

        $content = File::get($htaccess);
        $this->assertStringContainsString('Options -ExecCGI', $content);
        $this->assertStringContainsString('Require all denied', $content);
        $this->assertStringContainsString('php_flag engine off', $content);
    }

    public function test_create_backup_produces_zip_with_sql_uploads_and_manifest(): void
    {
        // Place a dummy uploaded receipt
        $dummyReceipt = $this->testUploadsDir . DIRECTORY_SEPARATOR . 'test_receipt_sample.txt';
        File::put($dummyReceipt, 'Receipt Document Contents for Testing');

        $result = $this->service->createBackup();

        $this->assertTrue($result['success']);
        $this->assertStringEndsWith('.zip', $result['filename']);
        $this->assertFileExists($result['path']);
        $this->assertGreaterThan(0, $result['size_bytes']);
        $this->assertGreaterThan(0, $result['tables_count']);
        $this->assertGreaterThanOrEqual(1, $result['uploads_count']);

        // Inspect zip archive entries
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($result['path']));

        // 1. database.sql
        $sqlContent = $zip->getFromName('database.sql');
        $this->assertNotFalse($sqlContent);
        $this->assertStringContainsString('Demo Delivery Logistics & Delivery Management System', (string) $sqlContent);

        // 2. manifest.json
        $manifestRaw = $zip->getFromName('manifest.json');
        $this->assertNotFalse($manifestRaw);
        $manifest = json_decode((string) $manifestRaw, true);
        $this->assertIsArray($manifest);
        $this->assertArrayHasKey('app_name', $manifest);
        $this->assertArrayHasKey('tables_count', $manifest);
        $this->assertArrayHasKey('rows_count', $manifest);
        $this->assertArrayHasKey('uploaded_files_count', $manifest);
        $this->assertGreaterThanOrEqual(1, $manifest['uploaded_files_count']);

        // 3. uploads/ entry
        $receiptInZip = $zip->getFromName('uploads/test_receipt_sample.txt');
        $this->assertSame('Receipt Document Contents for Testing', $receiptInZip);

        $zip->close();

        // Clean up dummy receipt and backup
        File::delete($dummyReceipt);
        $this->service->deleteBackup($result['filename']);
    }

    public function test_list_backups_includes_zip_and_reads_manifest(): void
    {
        $backup = $this->service->createBackup();

        $list = $this->service->listBackups();
        $this->assertNotEmpty($list);

        $found = null;
        foreach ($list as $b) {
            if ($b['filename'] === $backup['filename']) {
                $found = $b;
                break;
            }
        }

        $this->assertNotNull($found);
        $this->assertSame('zip', $found['extension']);
        $this->assertNotNull($found['manifest']);
        $this->assertArrayHasKey('tables_count', $found['manifest']);

        $this->service->deleteBackup($backup['filename']);
    }

    public function test_get_backup_path_guards_traversal(): void
    {
        $this->assertNull($this->service->getBackupPath('../../../etc/passwd'));
        $this->assertNull($this->service->getBackupPath('..\\..\\Windows\\System32\\cmd.exe'));
        $this->assertNull($this->service->getBackupPath('non_existent_file.zip'));
    }

    public function test_upload_backup_accepts_valid_extensions_and_rejects_dangerous_ones(): void
    {
        // Valid zip upload
        $zipFile = UploadedFile::fake()->create('test_upload.zip', 10, 'application/zip');
        $uploaded = $this->service->uploadBackup($zipFile);
        $this->assertTrue($uploaded['success']);
        $this->assertFileExists($uploaded['path']);
        $this->service->deleteBackup($uploaded['filename']);

        // Valid sql upload
        $sqlFile = UploadedFile::fake()->createWithContent('test_upload.sql', "SELECT 1;");
        $uploadedSql = $this->service->uploadBackup($sqlFile);
        $this->assertTrue($uploadedSql['success']);
        $this->assertFileExists($uploadedSql['path']);
        $this->service->deleteBackup($uploadedSql['filename']);

        // Invalid php script upload
        $this->expectException(\InvalidArgumentException::class);
        $phpFile = UploadedFile::fake()->create('malicious.php', 10);
        $this->service->uploadBackup($phpFile);
    }

    public function test_restore_backup_restores_sql_and_uploads_safely(): void
    {
        // Create a custom test ZIP with database.sql and an uploaded document
        $testZipName = 'test_restore_archive_' . time() . '.zip';
        $testZipPath = $this->storageDir . DIRECTORY_SEPARATOR . $testZipName;

        $zip = new ZipArchive();
        $zip->open($testZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('database.sql', "-- Test Restore SQL\nSELECT 1;\n");
        $zip->addFromString('uploads/restored_doc.txt', 'Restored Attachment Content');
        // Malicious entry that should be rejected/skipped during restore
        $zip->addFromString('uploads/backdoor.php', '<?php echo "evil"; ?>');
        $zip->close();

        $result = $this->service->restoreBackup($testZipName);

        $this->assertTrue($result['success']);
        $this->assertGreaterThanOrEqual(1, $result['uploads_restored']);

        // The safe text file should exist in public/uploads
        $restoredDoc = $this->testUploadsDir . DIRECTORY_SEPARATOR . 'restored_doc.txt';
        $this->assertFileExists($restoredDoc);
        $this->assertSame('Restored Attachment Content', File::get($restoredDoc));

        // The malicious script file MUST NOT be extracted
        $evilScript = $this->testUploadsDir . DIRECTORY_SEPARATOR . 'backdoor.php';
        $this->assertFileDoesNotExist($evilScript);

        // Clean up
        File::delete($restoredDoc);
        $this->service->deleteBackup($testZipName);
    }

    public function test_restore_backup_legacy_sql_file(): void
    {
        $testSqlName = 'test_legacy_' . time() . '.sql';
        $testSqlPath = $this->storageDir . DIRECTORY_SEPARATOR . $testSqlName;
        File::put($testSqlPath, "-- Legacy SQL\nSELECT 1;\n");

        $result = $this->service->restoreBackup($testSqlName);

        $this->assertTrue($result['success']);
        $this->assertSame($testSqlName, $result['filename']);

        $this->service->deleteBackup($testSqlName);
    }
}
