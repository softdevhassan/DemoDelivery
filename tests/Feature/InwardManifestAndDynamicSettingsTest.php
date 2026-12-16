<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InwardManifestAndDynamicSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'Active',
        ]);
    }

    /**
     * Test SettingService defaults contain labour and delivery costs.
     */
    public function test_setting_service_defaults_contain_labour_and_local_delivery_costs(): void
    {
        $defaults = SettingService::defaults();

        $this->assertArrayHasKey('default_labour_cost', $defaults);
        $this->assertSame('150.00', $defaults['default_labour_cost']);

        $this->assertArrayHasKey('default_local_delivery_cost', $defaults);
        $this->assertSame('50.00', $defaults['default_local_delivery_cost']);

        $this->assertEquals('150.00', SettingService::get('default_labour_cost'));
        $this->assertEquals('50.00', SettingService::get('default_local_delivery_cost'));
    }

    /**
     * Test SettingController updates operational rates with validation.
     */
    public function test_setting_controller_updates_operational_rates_with_validation(): void
    {
        $this->actingAs($this->admin);

        // Valid update
        $response = $this->post(route('settings.update'), [
            'brand_name' => 'ASAD GOODS TRANSPORT CO.',
            'sender_city' => 'Lahore',
            'receiver_city' => 'Sargodha',
            'office_address' => 'General Bus Stand, Goods Transport Area, Sargodha',
            'local_phone' => '0300-7654321',
            'default_labour_cost' => '175.50',
            'default_local_delivery_cost' => '65.00',
        ]);

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');

        $this->assertEquals('175.50', SettingService::get('default_labour_cost'));
        $this->assertEquals('65.00', SettingService::get('default_local_delivery_cost'));

        // Invalid negative number
        $invalidResponse = $this->post(route('settings.update'), [
            'brand_name' => 'ASAD GOODS TRANSPORT CO.',
            'sender_city' => 'Lahore',
            'receiver_city' => 'Sargodha',
            'office_address' => 'General Bus Stand, Goods Transport Area, Sargodha',
            'local_phone' => '0300-7654321',
            'default_labour_cost' => '-50',
            'default_local_delivery_cost' => 'invalid-cost',
        ]);

        $invalidResponse->assertSessionHasErrors(['default_labour_cost', 'default_local_delivery_cost']);
    }

    /**
     * Test settings index page renders Operational Rates & Defaults card.
     */
    public function test_settings_index_view_renders_operational_rates_card(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get(route('settings.index'));

        $response->assertOk();
        $response->assertSee('Operational Rates & Defaults', false);
        $response->assertSee('Service Charges (Rs.)');
        $response->assertSee('default_labour_cost');
    }

    /**
     * Test truck arrival create view receives dynamic settings and keyboard shortcuts.
     */
    public function test_truck_arrival_create_view_receives_dynamic_settings_and_shortcuts(): void
    {
        SettingService::set('default_labour_cost', '200.00');
        SettingService::set('default_local_delivery_cost', '75.00');

        $this->actingAs($this->admin);

        $response = $this->get(route('truck-arrivals.create'));

        $response->assertOk();
        $response->assertViewHas('defaultLabourCost', 200.00);
        $response->assertViewHas('defaultLocalDeliveryCost', 75.00);

        // Fixed route card should be completely removed
        $response->assertDontSee('Fixed Route');
        $response->assertDontSee('Logistics Route');

        // Shortcut helper bar should be present
        $response->assertSee('Shortcuts:');
        $response->assertSee('Ctrl+Enter');
        $response->assertSee('Alt+Del');
        $response->assertSee('Navigate Rows');

        // Three inline boxes: LHR, Lab, Del
        $response->assertSee('LHR');
        $response->assertSee('Lab');
        $response->assertSee('Del');
    }

    /**
     * Test truck arrival draft view also receives dynamic settings.
     */
    public function test_truck_arrival_draft_view_receives_dynamic_settings(): void
    {
        $truck = Truck::factory()->create(['is_active' => true]);
        $draft = TruckArrival::create([
            'code' => 'TA-DRAFT-999',
            'truck_id' => $truck->id,
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Test Driver',
            'driver_phone' => '03000000000',
            'challan_no' => 'CH-DRAFT-999',
            'declared_bilty_count' => 1,
            'status' => 'draft',
        ]);

        $this->actingAs($this->admin);

        $response = $this->get(route('truck-arrivals.draft', $draft->code));

        $response->assertOk();
        $response->assertViewHas('defaultLabourCost');
        $response->assertViewHas('defaultLocalDeliveryCost');
    }

    /**
     * Test git ignored files are not present in root.
     */
    public function test_cleaned_up_files_not_in_root(): void
    {
        $this->assertFileDoesNotExist(base_path('AGENTS.md'));
        $this->assertFileDoesNotExist(base_path('CLAUDE.md'));
        $this->assertFileDoesNotExist(base_path('PROJECT.md'));
        $this->assertFileDoesNotExist(base_path('_private/notes/AGENTS.md'));
        $this->assertFileDoesNotExist(base_path('_private/notes/CLAUDE.md'));
        $this->assertFileDoesNotExist(base_path('_private/notes/PROJECT.md'));
    }
}
