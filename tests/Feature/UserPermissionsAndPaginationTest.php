<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DeliveryStaff;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Truck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserPermissionsAndPaginationTest extends TestCase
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
                'username' => 'admin',
                'role' => 'Admin',
                'status' => 'Active',
                'permissions' => array_keys(User::PERMISSION_MODULES),
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );
    }

    /**
     * Test User model permissions constant, hasPermission, and hasAnyPermission.
     */
    public function test_user_model_permission_methods_and_constants(): void
    {
        $this->assertCount(12, User::PERMISSION_MODULES);
        $this->assertArrayHasKey('challans', User::PERMISSION_MODULES);
        $this->assertArrayHasKey('bilties', User::PERMISSION_MODULES);
        $this->assertArrayHasKey('vendors', User::PERMISSION_MODULES);
        $this->assertArrayHasKey('parties', User::PERMISSION_MODULES);
        $this->assertArrayHasKey('delivery_staff', User::PERMISSION_MODULES);
        $this->assertArrayHasKey('accounts', User::PERMISSION_MODULES);
        $this->assertArrayHasKey('expenses', User::PERMISSION_MODULES);
        $this->assertArrayHasKey('salaries', User::PERMISSION_MODULES);
        $this->assertArrayHasKey('payments', User::PERMISSION_MODULES);
        $this->assertArrayHasKey('transfers', User::PERMISSION_MODULES);
        $this->assertArrayHasKey('financial_reports', User::PERMISSION_MODULES);
        $this->assertArrayHasKey('settings_backups', User::PERMISSION_MODULES);

        // Admin has all permissions unconditionally
        $this->assertTrue($this->admin->hasPermission('payments'));
        $this->assertTrue($this->admin->hasPermission('vendors'));
        $this->assertTrue($this->admin->hasPermission('random_nonexistent_perm'));
        $this->assertTrue($this->admin->hasAnyPermission(['payments', 'unknown']));

        // Staff user with limited permissions
        $staff = User::factory()->create([
            'role' => 'Staff',
            'permissions' => ['challans', 'bilties'],
        ]);

        $this->assertTrue($staff->hasPermission('challans'));
        $this->assertTrue($staff->hasPermission('bilties'));
        $this->assertFalse($staff->hasPermission('trucks'));
        $this->assertFalse($staff->hasPermission('delivery_staff'));
        $this->assertFalse($staff->hasPermission('payments'));
        $this->assertFalse($staff->hasPermission('settings_backups'));

        $this->assertTrue($staff->hasAnyPermission(['payments', 'challans']));
        $this->assertFalse($staff->hasAnyPermission(['payments', 'parties']));
    }

    /**
     * Test permission middleware restricts unauthorized routes and permits authorized ones.
     */
    public function test_permission_middleware_restricts_unauthorized_routes(): void
    {
        $cashier = User::factory()->create([
            'role' => 'Staff',
            'permissions' => ['payments'],
        ]);

        $this->actingAs($cashier);

        // Can access payments
        $res = $this->get(route('payments.index'));
        $res->assertStatus(200);

        // Forbidden on parties, delivery staff, settings, backups, challans
        $this->get(route('parties.index'))->assertStatus(403);
        $this->get(route('delivery-staff.index'))->assertStatus(403);
        $this->get(route('settings.index'))->assertStatus(403);
        $this->get(route('backups.index'))->assertStatus(403);
        $this->get(route('truck-arrivals.index'))->assertStatus(403);
    }

    /**
     * Test administrator has full bypass access across all protected route groups.
     */
    public function test_administrator_has_full_bypass_access_to_all_modules(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('truck-arrivals.index'))->assertStatus(200);
        $this->get(route('bilties.index'))->assertStatus(200);
        $this->get(route('payments.index'))->assertStatus(200);
        $this->get(route('parties.index'))->assertStatus(200);
        $this->get(route('delivery-staff.index'))->assertStatus(200);
        $this->get(route('settings.index'))->assertStatus(200);
        $this->get(route('backups.index'))->assertStatus(200);
    }

    /**
     * Test creating a user stores permissions array and defaults role to Staff.
     */
    public function test_user_can_be_created_with_permissions_checkboxes(): void
    {
        $this->actingAs($this->admin);

        $createRes = $this->get(route('users.create'));
        $createRes->assertStatus(200);
        $createRes->assertDontSee('id="role"', false);
        $createRes->assertSee('name="permissions[]"', false);
        $createRes->assertSee('Vouchers');
        $createRes->assertSee('Payments');

        $storePayload = [
            'name' => 'Hamza Cashier',
            'username' => 'hamza_cashier',
            'email' => 'hamza@demodelivery.test',
            'status' => 'Active',
            'permissions' => ['payments', 'parties'],
            'password' => 'secretPassword123',
            'password_confirmation' => 'secretPassword123',
        ];

        $storeRes = $this->post(route('users.store'), $storePayload);
        $storeRes->assertRedirect(route('users.index'));

        $user = User::where('email', 'hamza@demodelivery.test')->first();
        $this->assertNotNull($user);
        $this->assertSame('Staff', $user->role);
        $this->assertEqualsCanonicalizing(['payments', 'parties'], (array) $user->permissions);
        $this->assertTrue($user->hasPermission('payments'));
        $this->assertTrue($user->hasPermission('parties'));
        $this->assertFalse($user->hasPermission('challans'));
    }

    /**
     * Test editing a user updates permissions and protects admin.
     */
    public function test_user_permissions_can_be_updated_and_admin_is_protected(): void
    {
        $this->actingAs($this->admin);

        $staff = User::factory()->create([
            'name' => 'Original Staff',
            'role' => 'Staff',
            'permissions' => ['challans'],
        ]);

        $editRes = $this->get(route('users.edit', $staff));
        $editRes->assertStatus(200);
        $editRes->assertDontSee('id="role"', false);
        $editRes->assertSee('name="permissions[]"', false);

        $updatePayload = [
            'name' => 'Updated Staff',
            'username' => 'updatedstaff',
            'email' => $staff->email,
            'status' => 'Active',
            'permissions' => ['challans', 'bilties', 'delivery_staff'],
        ];

        $updateRes = $this->put(route('users.update', $staff), $updatePayload);
        $updateRes->assertRedirect(route('users.index'));

        $staff->refresh();
        $this->assertSame('Updated Staff', $staff->name);
        $this->assertEqualsCanonicalizing(['challans', 'bilties', 'delivery_staff'], (array) $staff->permissions);

        // Edit Admin user
        $adminEditRes = $this->get(route('users.edit', $this->admin));
        $adminEditRes->assertStatus(200);
        $adminEditRes->assertSee('Administrator has unrestricted full access');

        // Attempt updating admin with reduced permissions
        $adminPayload = [
            'name' => 'System Admin',
            'username' => 'admin',
            'email' => $this->admin->email,
            'status' => 'Active',
            'permissions' => ['challans'], // stripped
        ];
        $this->put(route('users.update', $this->admin), $adminPayload);

        $this->admin->refresh();
        $this->assertSame('Admin', $this->admin->role);
        $this->assertTrue($this->admin->isAdmin());
        $this->assertTrue($this->admin->hasPermission('payments'));
    }

    /**
     * Test user index displays module badges and paginates at 100 by default.
     */
    public function test_user_index_displays_permission_badges_and_default_100_pagination(): void
    {
        $this->actingAs($this->admin);

        $staff = User::factory()->create([
            'role' => 'Staff',
            'permissions' => ['challans', 'payments'],
        ]);

        $indexRes = $this->get(route('users.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Admin (Full Access)');
        $indexRes->assertSee('Vouchers');
        $indexRes->assertSee('Payments');

        /** @var LengthAwarePaginator $usersPaginator */
        $usersPaginator = $indexRes->viewData('users');
        $this->assertSame(100, $usersPaginator->perPage());
    }

    /**
     * Test default 100-record pagination across Party, DeliveryStaff, Truck, and Payment controllers.
     */
    public function test_default_100_record_pagination_across_all_master_controllers(): void
    {
        $this->actingAs($this->admin);

        // 1. PartyController
        $partyRes = $this->get(route('parties.index'));
        $partyRes->assertStatus(200);
        /** @var LengthAwarePaginator $parties */
        $parties = $partyRes->viewData('parties');
        $this->assertSame(100, $parties->perPage());

        // 2. DeliveryStaffController
        $staffRes = $this->get(route('delivery-staff.index'));
        $staffRes->assertStatus(200);
        /** @var LengthAwarePaginator $staff */
        $staff = $staffRes->viewData('staff');
        $this->assertSame(100, $staff->perPage());

        // 3. VendorController
        $vendorRes = $this->get(route('vendors.index'));
        $vendorRes->assertStatus(200);
        /** @var LengthAwarePaginator $vendors */
        $vendors = $vendorRes->viewData('vendors');
        $this->assertSame(100, $vendors->perPage());

        // 4. PaymentController
        $paymentRes = $this->get(route('payments.index'));
        $paymentRes->assertStatus(200);
        /** @var LengthAwarePaginator $payments */
        $payments = $paymentRes->viewData('payments');
        $this->assertSame(100, $payments->perPage());
    }

    /**
     * Test sidebar links and universal search are strictly filtered by user permissions.
     */
    public function test_sidebar_and_search_strictly_filter_by_user_permissions(): void
    {
        $restrictedStaff = User::factory()->create([
            'role' => 'Staff',
            'permissions' => ['challans', 'bilties'],
        ]);

        $this->actingAs($restrictedStaff);

        // Sidebar on dashboard should show Challans and Bilties, but NOT Staff, Payments, Settings, Users
        $dashboardRes = $this->get(route('dashboard'));
        $dashboardRes->assertStatus(200);
        $dashboardRes->assertSee('Vouchers', false);
        $dashboardRes->assertSee('Bilties', false);
        $dashboardRes->assertDontSee('/delivery-staff"', false);
        $dashboardRes->assertDontSee('/payments"', false);
        $dashboardRes->assertDontSee('/settings"', false);
        $dashboardRes->assertDontSee('/users"', false);

        // Create a vendor and verify search for it is blocked/empty for restricted staff
        \App\Models\Vendor::create([
            'code' => 'VN-9999',
            'name' => 'Secret Vendor Transporter',
            'city' => 'Quetta',
            'phone' => '0300-9999999',
        ]);

        $searchRes = $this->getJson(route('search', ['q' => 'Secret Vendor']));
        $searchRes->assertStatus(200);
        $results = $searchRes->json('results');
        $this->assertEmpty($results);
    }
}
