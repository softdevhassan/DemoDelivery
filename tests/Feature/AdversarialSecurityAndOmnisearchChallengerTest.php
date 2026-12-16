<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bilty;
use App\Models\DeliveryStaff;
use App\Models\Party;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdversarialSecurityAndOmnisearchChallengerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $cashier;
    protected User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin@demodelivery.test'],
            [
                'name' => 'System Admin',
                'username' => 'admin',
                'role' => 'Admin',
                'status' => 'Active',
                'password' => Hash::make('password123'),
            ]
        );

        $this->cashier = User::create([
            'name' => 'Kamran Cashier',
            'username' => 'kamran_cashier',
            'email' => 'kamran@demodelivery.test',
            'role' => 'Cashier',
            'status' => 'Active',
            'password' => Hash::make('cashierPass123'),
        ]);

        $this->manager = User::create([
            'name' => 'Mansoor Manager',
            'username' => 'mansoor_mgr',
            'email' => 'mansoor@demodelivery.test',
            'role' => 'Manager',
            'status' => 'Active',
            'password' => Hash::make('managerPass123'),
        ]);
    }

    // =========================================================================
    // SECTION 1: OMNISEARCH EMPIRICAL VERIFICATION
    // =========================================================================

    /**
     * Requirement: Search for "Imran" -> MUST return delivery boy Imran Ali.
     * Also stress test variations: lowercase, uppercase, partial, phone, vehicle plate, CNIC.
     */
    public function test_omnisearch_imran_returns_delivery_boy_imran_ali(): void
    {
        $this->actingAs($this->admin);

        $staff = DeliveryStaff::create([
            'name' => 'Imran Ali',
            'phone' => '0300-7654321',
            'cnic' => '35202-1234567-1',
            'vehicle_type' => 'Suzuki Ravi',
            'vehicle_reg_no' => 'LHR-9876',
            'is_active' => true,
        ]);

        // 1. Exact query "Imran"
        $res = $this->getJson(route('search', ['q' => 'Imran']));
        $res->assertOk();
        $results = $res->json('results');
        $match = collect($results)->firstWhere('title', 'Imran Ali');
        $this->assertNotNull($match, 'Searching "Imran" MUST return delivery boy Imran Ali.');
        $this->assertSame('Delivery Staff', $match['group']);
        $this->assertSame(route('delivery-staff.edit', $staff), $match['url']);

        // 2. Lowercase query "imran"
        $resLower = $this->getJson(route('search', ['q' => 'imran']));
        $resLower->assertOk();
        $this->assertNotNull(collect($resLower->json('results'))->firstWhere('title', 'Imran Ali'));

        // 3. Uppercase query "IMRAN"
        $resUpper = $this->getJson(route('search', ['q' => 'IMRAN']));
        $resUpper->assertOk();
        $this->assertNotNull(collect($resUpper->json('results'))->firstWhere('title', 'Imran Ali'));

        // 4. Vehicle plate "LHR-9876"
        $resPlate = $this->getJson(route('search', ['q' => 'LHR-9876']));
        $resPlate->assertOk();
        $this->assertNotNull(collect($resPlate->json('results'))->firstWhere('title', 'Imran Ali'));

        // 5. Phone "0300-7654321"
        $resPhone = $this->getJson(route('search', ['q' => '0300-7654321']));
        $resPhone->assertOk();
        $this->assertNotNull(collect($resPhone->json('results'))->firstWhere('title', 'Imran Ali'));

        // 6. CNIC "35202-1234567"
        $resCnic = $this->getJson(route('search', ['q' => '35202-1234567']));
        $resCnic->assertOk();
        $this->assertNotNull(collect($resCnic->json('results'))->firstWhere('title', 'Imran Ali'));
    }

    /**
     * Requirement: Search for bilties -> verify the URL in results links to an HTML view
     * (`truck-arrivals.show` with `bilty_code`), NOT raw JSON `/bilties/{bilty}`.
     */
    public function test_omnisearch_bilties_links_to_html_view_not_raw_json(): void
    {
        $this->actingAs($this->admin);

        $truck = Truck::create([
            'truck_no' => 'LES-1199',
            'is_active' => true,
        ]);

        $party = Party::create([
            'name' => 'Sargodha Electric Traders',
            'phone' => '0321-9988776',
            'city' => 'Sargodha',
            'is_active' => true,
        ]);

        $arrival = TruckArrival::create([
            'truck_id' => $truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore Hub Logistics',
            'challan_no' => 'CH-ADV-8899',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $party->id,
            'manual_bilty_no' => 'BL-ADVERSARIAL-99',
            'receiver_name' => 'Tariq Electronic Store',
            'receiver_phone' => '0301-4433221',
            'receiver_address' => 'Kutchery Road, Sargodha',
            'item_name' => 'Copper Cables & Transformers',
            'booked_packages' => 8,
            'received_packages' => 8,
            'shortage_packages' => 0,
            'freight_amount' => 14000.0,
            'labour_amount' => 500.0,
            'net_amount' => 14500.0,
            'paid_amount' => 0.0,
            'balance_amount' => 14500.0,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // Search by manual bilty number
        $res = $this->getJson(route('search', ['q' => 'BL-ADVERSARIAL-99']));
        $res->assertOk();
        $results = $res->json('results');
        $match = collect($results)->firstWhere('group', 'Bilties');

        $this->assertNotNull($match, 'Bilty must be found in Omnisearch results.');
        $this->assertSame('Bilty #BL-ADVERSARIAL-99', $match['title']);

        // Check URL in search result
        $searchResultUrl = $match['url'];

        // Strict assertion 1: Must link to vouchers/truck-arrivals show
        $this->assertTrue(str_contains($searchResultUrl, 'vouchers/') || str_contains($searchResultUrl, 'truck-arrivals/'), 'URL must route to vouchers.');
        $this->assertStringContainsString('bilty_code=' . $bilty->code, $searchResultUrl, 'URL must include bilty_code parameter.');

        // Strict assertion 2: Must NOT link to raw JSON endpoint /bilties/{id} or /bilties/{code}
        $this->assertStringNotContainsString('/bilties/' . $bilty->id, $searchResultUrl, 'Must NOT link to raw JSON /bilties/{id}');
        $this->assertStringNotContainsString('/bilties/' . $bilty->code, $searchResultUrl, 'Must NOT link to raw JSON /bilties/{code}');

        // Strict assertion 3: Verify requesting the URL returns an HTML view, NOT JSON
        $viewResponse = $this->get($searchResultUrl);
        $viewResponse->assertOk();

        $contentType = $viewResponse->headers->get('Content-Type', '');
        $this->assertStringContainsString('text/html', $contentType, 'Target page MUST be text/html, not application/json.');
        $viewResponse->assertSee('BL-ADVERSARIAL-99');
        $viewResponse->assertSee('Tariq Electronic Store');
    }

    /**
     * Requirement: Search by arrival date.
     */
    public function test_omnisearch_by_arrival_date(): void
    {
        $this->actingAs($this->admin);

        $truck = Truck::create([
            'truck_no' => 'LES-2200',
            'is_active' => true,
        ]);

        $targetDate = Carbon::create(2026, 12, 25);
        $arrival = TruckArrival::create([
            'truck_id' => $truck->id,
            'arrival_date' => $targetDate->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-DATE-20261225',
            'declared_bilty_count' => 5,
            'actual_bilty_count' => 5,
            'status' => 'finalized',
        ]);

        // 1. Search ISO format '2026-12-25'
        $resIso = $this->getJson(route('search', ['q' => '2026-12-25']));
        $resIso->assertOk();
        $matchIso = collect($resIso->json('results'))->firstWhere('group', 'Truck Vouchers');
        $this->assertNotNull($matchIso, 'Should find inward arrival by ISO arrival date');
        $this->assertStringContainsString('CH-DATE-20261225', $matchIso['title']);

        // 2. Search partial date '2026-12'
        $resPart = $this->getJson(route('search', ['q' => '2026-12']));
        $resPart->assertOk();
        $matchPart = collect($resPart->json('results'))->firstWhere('group', 'Truck Vouchers');
        $this->assertNotNull($matchPart, 'Should find inward arrival by partial arrival date');
    }

    /**
     * Requirement: Search navigation pages.
     */
    public function test_omnisearch_navigation_pages(): void
    {
        $this->actingAs($this->admin);

        // Search 'Dashboard'
        $res = $this->getJson(route('search', ['q' => 'Dashboard']));
        $res->assertOk();
        $match = collect($res->json('results'))->firstWhere('title', 'Dashboard');
        $this->assertNotNull($match, 'Dashboard page must be found');
        $this->assertSame(route('dashboard'), $match['url']);

        // Search 'Trucks'
        $resTrucks = $this->getJson(route('search', ['q' => 'Trucks']));
        $resTrucks->assertOk();
        $matchTrucks = collect($resTrucks->json('results'))->firstWhere('title', 'Trucks');
        $this->assertNotNull($matchTrucks, 'Trucks navigation page must be found');
        $this->assertSame(route('trucks.index'), $matchTrucks['url']);

        // Search 'Settings'
        $resSettings = $this->getJson(route('search', ['q' => 'Settings']));
        $resSettings->assertOk();
        $matchSettings = collect($resSettings->json('results'))->firstWhere('title', 'Settings');
        $this->assertNotNull($matchSettings, 'Settings page must be found');
        $this->assertSame(route('settings.index'), $matchSettings['url']);
    }

    /**
     * Requirement: Verify non-admin users do not receive sensitive administration pages (Users, Backups) in search results.
     */
    public function test_omnisearch_non_admin_filtering_of_sensitive_pages(): void
    {
        // 1. Check Cashier cannot see Users or Backups in Omnisearch
        $this->actingAs($this->cashier);

        $resCashierUsers = $this->getJson(route('search', ['q' => 'Users']));
        $resCashierUsers->assertOk();
        $cashierUsersMatch = collect($resCashierUsers->json('results'))->firstWhere('title', 'Users Management');
        $this->assertNull($cashierUsersMatch, 'Cashier MUST NOT see Users Management in search results.');

        $resCashierBackups = $this->getJson(route('search', ['q' => 'Backups']));
        $resCashierBackups->assertOk();
        $cashierBackupsMatch = collect($resCashierBackups->json('results'))->firstWhere('title', 'Database Backups');
        $this->assertNull($cashierBackupsMatch, 'Cashier MUST NOT see Database Backups in search results.');

        // 2. Check Manager cannot see Users or Backups in Omnisearch
        $this->actingAs($this->manager);

        $resMgrUsers = $this->getJson(route('search', ['q' => 'Users']));
        $resMgrUsers->assertOk();
        $this->assertNull(collect($resMgrUsers->json('results'))->firstWhere('title', 'Users Management'), 'Manager MUST NOT see Users Management.');

        $resMgrBackups = $this->getJson(route('search', ['q' => 'Backups']));
        $resMgrBackups->assertOk();
        $this->assertNull(collect($resMgrBackups->json('results'))->firstWhere('title', 'Database Backups'), 'Manager MUST NOT see Database Backups.');

        // 3. Confirm Admin DOES see both
        $this->actingAs($this->admin);

        $resAdminUsers = $this->getJson(route('search', ['q' => 'Users']));
        $resAdminUsers->assertOk();
        $this->assertNotNull(collect($resAdminUsers->json('results'))->firstWhere('title', 'Users Management'), 'Admin MUST see Users Management.');

        $resAdminBackups = $this->getJson(route('search', ['q' => 'Backups']));
        $resAdminBackups->assertOk();
        $this->assertNotNull(collect($resAdminBackups->json('results'))->firstWhere('title', 'Database Backups'), 'Admin MUST see Database Backups.');
    }

    /**
     * Stress test: Omnisearch handles adversarial injection inputs without 500 error.
     */
    public function test_omnisearch_handles_adversarial_queries_cleanly(): void
    {
        $this->actingAs($this->admin);

        $attacks = [
            "' OR '1'='1",
            "admin'--",
            "<script>alert('xss')</script>",
            "%_%",
            "UNION SELECT 1, 2, 3--",
            "\\\0",
            str_repeat('A', 500),
        ];

        foreach ($attacks as $query) {
            $res = $this->getJson(route('search', ['q' => $query]));
            $res->assertOk();
            $this->assertIsArray($res->json('results'), "Search query '{$query}' must return a valid JSON array.");
        }
    }

    // =========================================================================
    // SECTION 2: SECURITY & AUTHORIZATION EMPIRICAL VERIFICATION
    // =========================================================================

    /**
     * Requirement: Verify non-admin users (Cashier, Manager) are strictly denied access
     * (HTTP 403 Forbidden) across ALL actions in `/users` and `/backups` (GET, POST, PUT, DELETE).
     */
    public function test_security_cashier_denied_all_actions_in_users_and_backups(): void
    {
        $this->actingAs($this->cashier);

        // --- Users Endpoints ---
        // 1. GET /users (index)
        $this->get(route('users.index'))->assertStatus(403);

        // 2. GET /users/create (create form)
        $this->get(route('users.create'))->assertStatus(403);

        // 3. POST /users (store)
        $this->post(route('users.store'), [
            'name' => 'Intruder',
            'email' => 'intruder@test.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertStatus(403);

        // 4. GET /users/{id}/edit (edit form)
        $this->get(route('users.edit', $this->admin))->assertStatus(403);

        // 5. PUT /users/{id} (update)
        $this->put(route('users.update', $this->admin), [
            'name' => 'Tampered Admin',
            'email' => 'demo.manager@demodelivery.test',
        ])->assertStatus(403);

        // 6. DELETE /users/{id} (destroy)
        $this->delete(route('users.destroy', $this->admin))->assertStatus(403);

        // 7. POST /users/{id}/toggle-status
        $this->post(route('users.toggle-status', $this->admin))->assertStatus(403);

        // --- Backups Endpoints ---
        // 8. GET /backups
        $this->get(route('backups.index'))->assertStatus(403);

        // 9. POST /backups/create
        $this->post(route('backups.create'))->assertStatus(403);

        // 10. GET /backups/download/{filename}
        $this->get(route('backups.download', 'test.sql'))->assertStatus(403);

        // 11. DELETE /backups/{filename}
        $this->delete(route('backups.destroy', 'test.sql'))->assertStatus(403);

        // 12. POST /backups/upload
        $fakeFile = UploadedFile::fake()->create('malicious.sql', 10);
        $this->post(route('backups.upload'), ['backup_file' => $fakeFile])->assertStatus(403);

        // 13. POST /backups/restore/{filename}
        $this->post(route('backups.restore', 'test.sql'))->assertStatus(403);

        // 14. POST /backups/upload-and-restore
        $this->post(route('backups.upload-and-restore'), ['backup_file' => $fakeFile])->assertStatus(403);
    }

    /**
     * Requirement: Verify Manager is also strictly denied across ALL actions in /users and /backups.
     */
    public function test_security_manager_denied_all_actions_in_users_and_backups(): void
    {
        $this->actingAs($this->manager);

        // --- Users Endpoints ---
        $this->get(route('users.index'))->assertStatus(403);
        $this->get(route('users.create'))->assertStatus(403);
        $this->post(route('users.store'), [
            'name' => 'Mgr Intruder',
            'email' => 'mgr_intruder@test.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertStatus(403);
        $this->get(route('users.edit', $this->admin))->assertStatus(403);
        $this->put(route('users.update', $this->admin), [
            'name' => 'Mgr Tampered',
            'email' => 'demo.manager@demodelivery.test',
        ])->assertStatus(403);
        $this->delete(route('users.destroy', $this->admin))->assertStatus(403);
        $this->post(route('users.toggle-status', $this->admin))->assertStatus(403);

        // --- Backups Endpoints ---
        $this->get(route('backups.index'))->assertStatus(403);
        $this->post(route('backups.create'))->assertStatus(403);
        $this->get(route('backups.download', 'test.sql'))->assertStatus(403);
        $this->delete(route('backups.destroy', 'test.sql'))->assertStatus(403);

        $fakeFile = UploadedFile::fake()->create('malicious.sql', 10);
        $this->post(route('backups.upload'), ['backup_file' => $fakeFile])->assertStatus(403);
        $this->post(route('backups.restore', 'test.sql'))->assertStatus(403);
        $this->post(route('backups.upload-and-restore'), ['backup_file' => $fakeFile])->assertStatus(403);
    }

    /**
     * Requirement: Verify primary system administrator cannot be deleted or deactivated.
     */
    public function test_security_primary_system_admin_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin);

        // 1. Attempt DELETE via route parameter User model ($this->admin->id)
        $resDeleteId = $this->delete(route('users.destroy', $this->admin));
        $resDeleteId->assertStatus(403);

        // 2. Attempt DELETE via literal username string '/users/admin'
        $resDeleteUsername = $this->delete('/users/admin');
        $resDeleteUsername->assertStatus(403);

        // 3. Attempt DELETE via literal email string.
        $resDeleteEmail = $this->delete('/users/admin@demodelivery.test');
        $resDeleteEmail->assertStatus(403);

        // 4. Attempt DELETE via literal ID 1
        $resDeleteLiteralOne = $this->delete('/users/1');
        $resDeleteLiteralOne->assertStatus(403);

        // Verify admin still exists in database
        $this->assertDatabaseHas('users', ['email' => 'admin@demodelivery.test']);
    }

    /**
     * Requirement: Verify primary system administrator cannot be deactivated or demoted.
     */
    public function test_security_primary_system_admin_cannot_be_deactivated_or_demoted(): void
    {
        $this->actingAs($this->admin);

        // 1. Attempt status toggle
        $resToggle = $this->post(route('users.toggle-status', $this->admin));
        $resToggle->assertStatus(403);
        $this->assertSame('Active', $this->admin->fresh()->status);

        // 2. Attempt updating status to 'Inactive' and role to 'Cashier' via PUT
        $resUpdate = $this->put(route('users.update', $this->admin), [
            'name' => 'System Admin',
            'email' => 'demo.manager@demodelivery.test',
            'username' => 'admin',
            'role' => 'Cashier',
            'status' => 'Inactive',
        ]);
        $resUpdate->assertRedirect(route('users.index'));

        // Refresh admin from DB and ensure role is STILL Admin and status is STILL Active
        $freshAdmin = $this->admin->fresh();
        $this->assertSame('Admin', $freshAdmin->role, 'System administrator role cannot be altered.');
        $this->assertSame('Active', $freshAdmin->status, 'System administrator status cannot be deactivated.');
    }

    /**
     * Stress test: User cannot delete their own active session account.
     */
    public function test_security_user_cannot_delete_own_session_account(): void
    {
        $secondAdmin = User::create([
            'name' => 'Second Admin',
            'username' => 'admin_two',
            'email' => 'admin2@demodelivery.test',
            'role' => 'Admin',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);

        $this->actingAs($secondAdmin);

        // Attempting to delete own account via JSON returns 422
        $resJson = $this->deleteJson(route('users.destroy', $secondAdmin));
        $resJson->assertStatus(422);
        $this->assertFalse($resJson->json('status'));

        // Attempting via regular request redirects with error flash
        $resRedirect = $this->delete(route('users.destroy', $secondAdmin));
        $resRedirect->assertRedirect(route('users.index'));
        $resRedirect->assertSessionHas('error');

        // Account still exists
        $this->assertDatabaseHas('users', ['id' => $secondAdmin->id]);
    }

    /**
     * Stress test: Directory traversal attacks on backups endpoints are rejected.
     */
    public function test_security_backups_directory_traversal_is_blocked(): void
    {
        $this->actingAs($this->admin);

        $traversals = [
            '../../.env',
            '..\\..\\storage\\logs\\laravel.log',
            '%2e%2e%2f%2e%2e%2fetc%2fpasswd',
        ];

        foreach ($traversals as $badFile) {
            // Download traversal
            $resDown = $this->get(route('backups.download', $badFile));
            $this->assertTrue(in_array($resDown->status(), [404, 302, 500], true));

            // Destroy traversal
            $resDel = $this->delete(route('backups.destroy', $badFile));
            $this->assertTrue(in_array($resDel->status(), [404, 302], true));
        }
    }

    /**
     * Requirement: Verify case-insensitive username login (`admin`, `Admin`, `ADMIN`, etc.).
     */
    public function test_auth_case_insensitive_username_and_email_login(): void
    {
        $cases = ['admin', 'Admin', 'ADMIN', 'AdMiN'];

        foreach ($cases as $loginInput) {
            $this->post('/logout');

            $res = $this->post('/login', [
                'login' => $loginInput,
                'password' => 'password123',
            ]);

            $res->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs($this->admin, null);
        }

        // Also test case-insensitive email.
        $this->post('/logout');
        $resEmailUpper = $this->post('/login', [
            'login' => 'ADMIN@DEMODELIVERY.TEST',
            'password' => 'password123',
        ]);
        $resEmailUpper->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->admin, null);
    }

    /**
     * Requirement: Verify rate limiting and deactivated account blocking.
     */
    public function test_auth_deactivated_account_blocking(): void
    {
        $deactivated = User::create([
            'name' => 'Deactivated User',
            'username' => 'blocked_user',
            'email' => 'blocked@demodelivery.test',
            'role' => 'Cashier',
            'status' => 'Inactive',
            'password' => Hash::make('secretPass123'),
        ]);

        $res = $this->post('/login', [
            'login' => 'blocked_user',
            'password' => 'secretPass123',
        ]);

        $res->assertRedirect();
        $res->assertSessionHas('error', 'Your account is deactivated. Please contact an administrator.');
        $this->assertGuest();
    }

    /**
     * Requirement: Verify rate limiting after 5 consecutive failed attempts.
     */
    public function test_auth_rate_limiting_enforced(): void
    {
        RateLimiter::clear('spammer|127.0.0.1');

        for ($i = 1; $i <= 5; $i++) {
            $res = $this->post('/login', [
                'login' => 'spammer',
                'password' => 'wrongpassword',
            ]);
            $res->assertSessionHas('error');
        }

        // 6th attempt MUST be blocked by rate limiter
        $resBlocked = $this->post('/login', [
            'login' => 'spammer',
            'password' => 'wrongpassword',
        ]);

        $resBlocked->assertSessionHas('error');
        $this->assertStringContainsString('Too many login attempts', (string) session('error'));
    }

    /**
     * Stress test: Unauthenticated guests are redirected to login for search, users, and backups.
     */
    public function test_security_unauthenticated_guests_redirected_to_login(): void
    {
        $this->get(route('search', ['q' => 'anything']))->assertRedirect(route('login'));
        $this->get(route('users.index'))->assertRedirect(route('login'));
        $this->get(route('backups.index'))->assertRedirect(route('login'));
    }
}
