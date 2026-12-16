<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DummyDataSeeder;
use Database\Seeders\EssentialDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthAndUserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /**
     * Requirement 5: Test EssentialDataSeeder runs independently and populates admin and settings.
     */
    public function test_essential_data_seeder_populates_admin_and_settings(): void
    {
        $this->seed(EssentialDataSeeder::class);

        $admin = User::where('email', 'admin@demodelivery.test')->first();
        $this->assertNotNull($admin);
        $this->assertSame('admin', $admin->username);
        $this->assertSame('Admin', $admin->role);
        $this->assertSame('Active', $admin->status);
        $this->assertTrue(Hash::check('admin123', $admin->password));

        // Company settings seeded
        $this->assertDatabaseHas('settings', ['key' => 'brand_name']);
    }

    /**
     * Requirement 5: Test DatabaseSeeder calls EssentialDataSeeder cleanly without dummy data.
     */
    public function test_database_seeder_executes_successfully(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@demodelivery.test')->first();
        $this->assertNotNull($admin);
        $this->assertSame('admin', $admin->username);

        // Dummy data is excluded by default
        $this->assertDatabaseMissing('trucks', ['truck_no' => 'LES-4521']);
        $this->assertDatabaseMissing('delivery_staff', ['name' => 'Imran Ali']);
        $this->assertDatabaseMissing('parties', ['name' => 'Al-Karam Fabrics']);
    }

    /**
     * Requirement 5: Test DummyDataSeeder can run independently without nested EssentialDataSeeder call.
     */
    public function test_dummy_data_seeder_runs_independently(): void
    {
        $this->seed(EssentialDataSeeder::class);
        $this->seed(DummyDataSeeder::class);

        $this->assertDatabaseHas('trucks', ['truck_no' => 'LES-4521']);
        $this->assertDatabaseHas('delivery_staff', ['name' => 'Imran Ali']);
        $this->assertDatabaseHas('parties', ['name' => 'Al-Karam Fabrics']);
        $this->assertDatabaseHas('truck_arrivals', ['challan_no' => 'LHR-2611-01']);
    }

    /**
     * Requirement 6: Test login page renders with completely empty inputs on load.
     */
    public function test_login_page_renders_with_empty_inputs_on_load(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        // Check login input has empty value on load
        $response->assertSee('value=""', false);
        $response->assertDontSee('value="admin"', false);
        $response->assertDontSee('value="admin@demodelivery.test"', false);
    }

    /**
     * Requirement 6: Test login with username as primary.
     */
    public function test_user_can_login_with_username_as_primary(): void
    {
        $this->seed(EssentialDataSeeder::class);

        $response = $this->post('/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertSame('admin', auth()->user()?->username);
    }

    /**
     * Requirement 6: Test login with phone number as optional identifier.
     */
    public function test_user_can_login_with_phone_number_optional(): void
    {
        $this->seed(EssentialDataSeeder::class);

        // Sign in using phone entered in the primary username/phone field
        $response = $this->post('/login', [
            'username' => '03000000000',
            'password' => 'admin123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertSame('admin', auth()->user()?->username);
        $this->assertSame('03000000000', auth()->user()?->phone);
    }

    /**
     * Requirement 6: Test login page renders username/phone and does not have email input.
     */
    public function test_login_page_renders_username_and_phone_without_email_input(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        $response->assertSee('name="username"', false);
        $response->assertSee('Username or Phone', false);
        $response->assertDontSee('name="email"', false);
    }

    /**
     * Requirement 6: Test legacy login with email still works as transparent fallback.
     */
    public function test_user_can_login_with_email(): void
    {
        $this->seed(EssentialDataSeeder::class);

        $response = $this->post('/login', [
            'login' => 'admin@demodelivery.test',
            'password' => 'admin123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertSame('admin@demodelivery.test', auth()->user()?->email);
    }

    /**
     * Requirement 6: Test login with username (and case-insensitivity).
     */
    public function test_user_can_login_with_username_case_insensitive(): void
    {
        $this->seed(EssentialDataSeeder::class);

        // Test lowercase username
        $response = $this->post('/login', [
            'login' => 'admin',
            'password' => 'admin123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        // Logout
        $this->post('/logout');
        $this->assertGuest();

        // Test uppercase username
        $responseUpper = $this->post('/login', [
            'login' => 'ADMIN',
            'password' => 'admin123',
        ]);

        $responseUpper->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    /**
     * Requirement 6: Test inactive user rejection.
     */
    public function test_inactive_user_cannot_login(): void
    {
        $inactiveUser = User::create([
            'name' => 'Inactive Cashier',
            'username' => 'inactive_cashier',
            'email' => 'inactive@demodelivery.test',
            'role' => 'Cashier',
            'status' => 'Inactive',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'login' => 'inactive_cashier',
            'password' => 'password123',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error', 'Your account is deactivated. Please contact an administrator.');
        $this->assertGuest();
    }

    /**
     * Requirement 6: Test failed login rate limiting after 5 attempts.
     */
    public function test_login_rate_limiting_after_repeated_failures(): void
    {
        RateLimiter::clear('badlogin|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $response = $this->post('/login', [
                'login' => 'badlogin',
                'password' => 'wrongpassword',
            ]);
            $response->assertSessionHas('error', 'The username (or phone number) or password you entered is incorrect.');
        }

        // 6th attempt should be blocked
        $blockedResponse = $this->post('/login', [
            'login' => 'badlogin',
            'password' => 'wrongpassword',
        ]);

        $blockedResponse->assertSessionHas('error');
        $this->assertStringContainsString('Too many login attempts', session('error'));
    }

    /**
     * Requirement 9: Test Admin can view users index, while Cashier and Manager get 403 Forbidden.
     */
    public function test_users_index_authorization(): void
    {
        $this->seed(EssentialDataSeeder::class);
        $admin = User::where('email', 'admin@demodelivery.test')->firstOrFail();

        $cashier = User::create([
            'name' => 'Test Cashier',
            'username' => 'cashier_one',
            'email' => 'cashier1@demodelivery.test',
            'role' => 'Cashier',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);

        $manager = User::create([
            'name' => 'Test Manager',
            'username' => 'manager_one',
            'email' => 'manager1@demodelivery.test',
            'role' => 'Manager',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);

        // Admin: 200 OK
        $this->actingAs($admin)->get('/users')->assertStatus(200);

        // Cashier: 403 Forbidden
        $this->actingAs($cashier)->get('/users')->assertStatus(403);

        // Manager: 403 Forbidden
        $this->actingAs($manager)->get('/users')->assertStatus(403);
    }

    /**
     * Requirement 9: Test user creation and validation by Admin, and rejection for non-admins.
     */
    public function test_user_creation_and_authorization(): void
    {
        $this->seed(EssentialDataSeeder::class);
        $admin = User::where('email', 'admin@demodelivery.test')->firstOrFail();

        $cashier = User::create([
            'name' => 'Staff Cashier',
            'username' => 'staff_cashier',
            'email' => 'staff_cashier@demodelivery.test',
            'role' => 'Cashier',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);

        // Cashier cannot create
        $this->actingAs($cashier)->get('/users/create')->assertStatus(403);
        $this->actingAs($cashier)->post('/users', [
            'name' => 'New User',
            'username' => 'newuser',
            'email' => 'newuser@demodelivery.test',
            'role' => 'Cashier',
            'status' => 'Active',
            'password' => 'secretPassword123',
            'password_confirmation' => 'secretPassword123',
        ])->assertStatus(403);

        // Admin can view create form
        $this->actingAs($admin)->get('/users/create')->assertStatus(200);

        // Admin can store new user
        $storeResponse = $this->actingAs($admin)->post('/users', [
            'name' => 'New Staff Member',
            'username' => 'newstaff',
            'email' => 'newstaff@demodelivery.test',
            'role' => 'Cashier',
            'status' => 'Active',
            'password' => 'secretPassword123',
            'password_confirmation' => 'secretPassword123',
        ]);

        $storeResponse->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'username' => 'newstaff',
            'email' => 'newstaff@demodelivery.test',
            'role' => 'Cashier',
            'status' => 'Active',
        ]);
    }

    /**
     * Requirement 9: Test user update and authorization.
     */
    public function test_user_update_and_authorization(): void
    {
        $this->seed(EssentialDataSeeder::class);
        $admin = User::where('email', 'admin@demodelivery.test')->firstOrFail();

        $targetUser = User::create([
            'name' => 'Target User',
            'username' => 'targetuser',
            'email' => 'target@demodelivery.test',
            'role' => 'Cashier',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);

        $cashier = User::create([
            'name' => 'Other Cashier',
            'username' => 'other_cashier',
            'email' => 'other_cashier@demodelivery.test',
            'role' => 'Cashier',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);

        // Cashier cannot edit or update
        $this->actingAs($cashier)->get("/users/{$targetUser->id}/edit")->assertStatus(403);
        $this->actingAs($cashier)->put("/users/{$targetUser->id}", [
            'name' => 'Hacked Name',
            'email' => 'hacked@demodelivery.test',
            'role' => 'Admin',
            'status' => 'Active',
        ])->assertStatus(403);

        // Admin can edit and update
        $this->actingAs($admin)->get("/users/{$targetUser->id}/edit")->assertStatus(200);

        $updateResponse = $this->actingAs($admin)->put("/users/{$targetUser->id}", [
            'name' => 'Updated Manager',
            'username' => 'target_manager',
            'email' => 'target_manager@demodelivery.test',
            'role' => 'Manager',
            'status' => 'Active',
        ]);

        $updateResponse->assertRedirect(route('users.index'));
        $targetUser->refresh();
        $this->assertSame('Updated Manager', $targetUser->name);
        $this->assertSame('target_manager', $targetUser->username);
        $this->assertSame('Manager', $targetUser->role);
    }

    /**
     * Requirement 9: Test deleting system administrator is strictly forbidden (403).
     */
    public function test_system_administrator_cannot_be_deleted(): void
    {
        $this->seed(EssentialDataSeeder::class);
        $admin = User::where('email', 'admin@demodelivery.test')->firstOrFail();

        // Admin attempting to delete by id, email, username
        $this->actingAs($admin)->delete("/users/{$admin->id}")->assertStatus(403);
        $this->actingAs($admin)->delete('/users/admin@demodelivery.test')->assertStatus(403);
        $this->actingAs($admin)->delete('/users/admin')->assertStatus(403);

        $this->assertDatabaseHas('users', ['email' => 'admin@demodelivery.test']);
    }

    /**
     * Requirement 9: Test deleting own logged-in account is rejected (422).
     */
    public function test_user_cannot_delete_own_account(): void
    {
        $this->seed(EssentialDataSeeder::class);

        $admin2 = User::create([
            'name' => 'Second Admin',
            'username' => 'admin_two',
            'email' => 'admin2@demodelivery.test',
            'role' => 'Admin',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->actingAs($admin2)->delete("/users/{$admin2->id}");
        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('error', 'You cannot delete your own logged-in account.');

        $jsonResponse = $this->actingAs($admin2)->deleteJson("/users/{$admin2->id}");
        $jsonResponse->assertStatus(422);

        $this->assertDatabaseHas('users', ['id' => $admin2->id]);
    }

    /**
     * Requirement 9: Test regular user deletion by admin and rejection for non-admins.
     */
    public function test_regular_user_deletion(): void
    {
        $this->seed(EssentialDataSeeder::class);
        $admin = User::where('email', 'admin@demodelivery.test')->firstOrFail();

        $cashier = User::create([
            'name' => 'Cashier Guy',
            'username' => 'cashier_guy',
            'email' => 'cashier_guy@demodelivery.test',
            'role' => 'Cashier',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);

        $victim = User::create([
            'name' => 'Victim User',
            'username' => 'victim',
            'email' => 'victim@demodelivery.test',
            'role' => 'Cashier',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);

        // Cashier cannot delete victim
        $this->actingAs($cashier)->delete("/users/{$victim->id}")->assertStatus(403);
        $this->assertDatabaseHas('users', ['id' => $victim->id]);

        // Admin can delete victim
        $deleteResponse = $this->actingAs($admin)->delete("/users/{$victim->id}");
        $deleteResponse->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $victim->id]);
    }

    /**
     * Requirement 9: Test toggleStatus authorization and behavior.
     */
    public function test_toggle_status_authorization_and_behavior(): void
    {
        $this->seed(EssentialDataSeeder::class);
        $admin = User::where('email', 'admin@demodelivery.test')->firstOrFail();

        $cashier = User::create([
            'name' => 'Cashier Operator',
            'username' => 'cashier_operator',
            'email' => 'operator@demodelivery.test',
            'role' => 'Cashier',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);

        $target = User::create([
            'name' => 'Target User',
            'username' => 'target_toggle',
            'email' => 'target_toggle@demodelivery.test',
            'role' => 'Cashier',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);

        // Cashier cannot toggle status
        $this->actingAs($cashier)->post(route('users.toggle-status', $target))->assertStatus(403);
        $this->assertSame('Active', $target->fresh()->status);

        // Admin cannot toggle system admin status
        $this->actingAs($admin)->post(route('users.toggle-status', $admin))->assertStatus(403);
        $this->assertSame('Active', $admin->fresh()->status);

        // Admin can toggle regular user status: Active -> Inactive
        $this->actingAs($admin)->post(route('users.toggle-status', $target))->assertRedirect();
        $this->assertSame('Inactive', $target->fresh()->status);

        // Admin can toggle regular user status: Inactive -> Active
        $this->actingAs($admin)->post(route('users.toggle-status', $target))->assertRedirect();
        $this->assertSame('Active', $target->fresh()->status);
    }
}
