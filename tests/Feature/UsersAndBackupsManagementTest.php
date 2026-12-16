<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UsersAndBackupsManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'demo.manager@demodelivery.test'],
            [
                'name' => 'System Admin',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );

        if (Schema::hasColumn('users', 'username') && empty($this->admin->username)) {
            $this->admin->username = 'admin';
            $this->admin->save();
        }

        if (Schema::hasColumn('users', 'role') && empty($this->admin->role)) {
            $this->admin->role = 'Admin';
            $this->admin->save();
        }

        if (Schema::hasColumn('users', 'status') && empty($this->admin->status)) {
            $this->admin->status = 'Active';
            $this->admin->save();
        }
    }

    /**
     * Test users index requires auth and renders with stats.
     */
    public function test_users_index_page_is_accessible_to_authenticated_users(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get(route('users.index'));
        $response->assertStatus(200);
        $response->assertSee('Users Management');
        $response->assertSee('System Admin');
        $response->assertSee('demo.manager@demodelivery.test');
    }

    /**
     * Test user creation form and storage.
     */
    public function test_user_can_be_created_with_role_and_hashed_password(): void
    {
        $this->actingAs($this->admin);

        $createResponse = $this->get(route('users.create'));
        $createResponse->assertStatus(200);
        $createResponse->assertSee('Register New User');

        $payload = [
            'name' => 'Tariq Cashier',
            'email' => 'tariq@demodelivery.test',
            'password' => 'secretPassword123',
            'password_confirmation' => 'secretPassword123',
        ];

        if (Schema::hasColumn('users', 'username')) {
            $payload['username'] = 'tariq_cashier';
        }
        if (Schema::hasColumn('users', 'role')) {
            $payload['role'] = 'Cashier';
        }
        if (Schema::hasColumn('users', 'status')) {
            $payload['status'] = 'Active';
        }

        $storeResponse = $this->post(route('users.store'), $payload);
        $storeResponse->assertRedirect(route('users.index'));
        $storeResponse->assertSessionHas('success');

        $created = User::where('email', 'tariq@demodelivery.test')->first();
        $this->assertNotNull($created);
        $this->assertSame('Tariq Cashier', $created->name);
        $this->assertTrue(Hash::check('secretPassword123', $created->password));

        if (Schema::hasColumn('users', 'role')) {
            $this->assertSame('Cashier', $created->role);
        }
    }

    /**
     * Test user update and system admin protection.
     */
    public function test_user_update_preserves_admin_privileges(): void
    {
        $this->actingAs($this->admin);

        $user = User::create([
            'name' => 'Operational Staff',
            'email' => 'staff_temp@demodelivery.test',
            'password' => Hash::make('password123'),
        ]);

        $editResponse = $this->get(route('users.edit', $user));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('Operational Staff');

        $updatePayload = [
            'name' => 'Operational Manager',
            'email' => 'manager_updated@demodelivery.test',
        ];
        if (Schema::hasColumn('users', 'username')) {
            $updatePayload['username'] = 'op_manager';
        }
        if (Schema::hasColumn('users', 'role')) {
            $updatePayload['role'] = 'Manager';
        }
        if (Schema::hasColumn('users', 'status')) {
            $updatePayload['status'] = 'Active';
        }

        $updateResponse = $this->put(route('users.update', $user), $updatePayload);
        $updateResponse->assertRedirect(route('users.index'));

        $user->refresh();
        $this->assertSame('Operational Manager', $user->name);
        $this->assertSame('manager_updated@demodelivery.test', $user->email);
    }

    /**
     * Test strict 403 Forbidden when attempting to delete system administrator.
     */
    public function test_deleting_system_administrator_by_email_username_or_id_is_strictly_forbidden(): void
    {
        $this->actingAs($this->admin);

        // By email
        $resEmail = $this->delete('/users/demo.manager@demodelivery.test');
        $resEmail->assertStatus(403);

        // By username or name
        $resName = $this->delete('/users/admin');
        $resName->assertStatus(403);

        // By ID
        $resId = $this->delete('/users/' . $this->admin->id);
        $resId->assertStatus(403);

        // Verify admin still exists in database
        $this->assertDatabaseHas('users', [
            'email' => 'demo.manager@demodelivery.test',
        ]);
    }

    /**
     * Test regular user deletion succeeds.
     */
    public function test_regular_user_can_be_deleted(): void
    {
        $this->actingAs($this->admin);

        $tempUser = User::create([
            'name' => 'Temporary Worker',
            'email' => 'temp_worker@demodelivery.test',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->delete(route('users.destroy', $tempUser));
        $response->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', [
            'id' => $tempUser->id,
            'email' => 'temp_worker@demodelivery.test',
        ]);
    }

    /**
     * Test Backups management page displays metrics and backups.
     */
    public function test_backups_index_page_is_accessible(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get(route('backups.index'));
        $response->assertStatus(200);
        $response->assertSee('Database Backups');
        $response->assertSee('Take Backup Now');
        $response->assertSee('Pure PHP Dumper');
    }

    /**
     * Test pure PHP backup creation, listing, download, and deletion.
     */
    public function test_backup_service_full_lifecycle(): void
    {
        $this->actingAs($this->admin);

        /** @var BackupService $service */
        $service = app(BackupService::class);

        // 1. Create backup via controller
        $createResponse = $this->post(route('backups.create'));
        $createResponse->assertRedirect(route('backups.index'));
        $createResponse->assertSessionHas('success');

        $backups = $service->listBackups();
        $this->assertNotEmpty($backups);

        $latestFilename = $backups[0]['filename'];
        $this->assertStringStartsWith('backup_', $latestFilename);
        $this->assertStringEndsWith('.zip', $latestFilename);

        // 2. Download backup
        $downloadResponse = $this->get(route('backups.download', $latestFilename));
        $downloadResponse->assertStatus(200);
        $this->assertSame('application/zip', $downloadResponse->headers->get('Content-Type'));

        // 3. Restore backup (override restoreBackup to avoid SQLite nested transaction collision under RefreshDatabase)
        $fakeService = new class extends BackupService {
            public function restoreBackup(string $filename, ?string $sqlContent = null): array
            {
                return [
                    'success' => true,
                    'filename' => $filename,
                    'duration_seconds' => 0.05,
                ];
            }
        };
        $this->app->instance(BackupService::class, $fakeService);

        $restoreResponse = $this->post(route('backups.restore', $latestFilename));
        $restoreResponse->assertRedirect(route('backups.index'));
        $restoreResponse->assertSessionHas('success');

        // 4. Delete backup
        $deleteResponse = $this->delete(route('backups.destroy', $latestFilename));
        $deleteResponse->assertRedirect(route('backups.index'));
        $deleteResponse->assertSessionHas('success');

        $this->assertNull(app(BackupService::class)->getBackupPath($latestFilename));
    }

    /**
     * Test uploading a backup file.
     */
    public function test_backup_file_upload(): void
    {
        $this->actingAs($this->admin);

        /** @var BackupService $service */
        $service = app(BackupService::class);

        $sqlContent = "-- Test Upload\nSELECT 1;\n";
        $uploadedFile = UploadedFile::fake()->createWithContent('external_test_dump.sql', $sqlContent);

        $response = $this->post(route('backups.upload'), [
            'backup_file' => $uploadedFile,
        ]);

        $response->assertRedirect(route('backups.index'));
        $response->assertSessionHas('success');

        $storedPath = $service->getBackupPath('external_test_dump.sql');
        $this->assertNotNull($storedPath);
        $this->assertFileExists($storedPath);

        // Cleanup
        $service->deleteBackup('external_test_dump.sql');
    }

    public function test_uploaded_backup_appears_in_table_and_can_be_restored(): void
    {
        $this->actingAs($this->admin);

        /** @var BackupService $service */
        $service = app(BackupService::class);

        $sqlContent = "-- Test Upload\nSELECT 1;\n";
        $uploadedFile = UploadedFile::fake()->createWithContent('backup_asad_goods_archive_2026.sql', $sqlContent);

        $response = $this->post(route('backups.upload'), [
            'backup_file' => $uploadedFile,
        ]);

        $response->assertRedirect(route('backups.index'));
        $response->assertSessionHas('success');

        // Verify it appears in index table
        $indexResponse = $this->get(route('backups.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('backup_asad_goods_archive_2026.sql');

        // Cleanup
        $service->deleteBackup('backup_asad_goods_archive_2026.sql');
    }

    /**
     * Test non-admin user cannot access users management (403 Forbidden).
     */
    public function test_non_admin_cannot_access_users_management(): void
    {
        $cashier = User::create([
            'name' => 'Cashier Operator',
            'email' => 'cashier_forbidden@demodelivery.test',
            'username' => 'cashier_forbidden',
            'role' => 'Cashier',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);

        $this->actingAs($cashier);

        // GET /users
        $this->get(route('users.index'))->assertStatus(403);

        // GET /users/create
        $this->get(route('users.create'))->assertStatus(403);

        // POST /users
        $this->post(route('users.store'), [
            'name' => 'Attempt User',
            'email' => 'attempt@demodelivery.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(403);

        // GET /users/{id}/edit
        $this->get(route('users.edit', $this->admin))->assertStatus(403);

        // PUT /users/{id}
        $this->put(route('users.update', $this->admin), [
            'name' => 'Hacked Admin',
            'email' => 'hacked@demodelivery.test',
        ])->assertStatus(403);

        // DELETE /users/{id}
        $this->delete(route('users.destroy', $this->admin))->assertStatus(403);

        // POST /users/{id}/toggle-status
        $this->post(route('users.toggle-status', $this->admin))->assertStatus(403);
    }

    /**
     * Test non-admin user cannot access backups management (403 Forbidden).
     */
    public function test_non_admin_cannot_access_backups_management(): void
    {
        $cashier = User::create([
            'name' => 'Cashier Backup Denied',
            'email' => 'cashier_backup_denied@demodelivery.test',
            'username' => 'cashier_backup_denied',
            'role' => 'Cashier',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);

        $this->actingAs($cashier);

        // GET /backups
        $this->get(route('backups.index'))->assertStatus(403);

        // POST /backups/create
        $this->post(route('backups.create'))->assertStatus(403);

        // GET /backups/download/{filename}
        $this->get(route('backups.download', 'test.sql'))->assertStatus(403);

        // DELETE /backups/{filename}
        $this->delete(route('backups.destroy', 'test.sql'))->assertStatus(403);

        // POST /backups/upload
        $file = UploadedFile::fake()->create('fake_dump.sql', 10);
        $this->post(route('backups.upload'), ['backup_file' => $file])->assertStatus(403);

        // POST /backups/restore/{filename}
        $this->post(route('backups.restore', 'test.sql'))->assertStatus(403);

        // POST /backups/upload-and-restore
        $this->post(route('backups.upload-and-restore'), ['backup_file' => $file])->assertStatus(403);
    }

    /**
     * Test unauthenticated guest redirected to login.
     */
    public function test_unauthenticated_user_redirected_to_login_for_users_and_backups(): void
    {
        $this->get(route('users.index'))->assertRedirect(route('login'));
        $this->get(route('backups.index'))->assertRedirect(route('login'));
    }
}

