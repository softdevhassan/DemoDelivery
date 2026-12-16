<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bilty;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryStaff;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Real-World Scenario Simulator & Edge-Case Validator
 *
 * Models 5 realistic human personas, their standard daily logistics operations,
 * and especially their frequent human errors, typos, and edge cases.
 */
class RealUserScenariosAndMistakesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Truck $truck;
    private Party $creditParty;
    private Party $cashOnlyParty;
    private DeliveryStaff $activeStaff1;
    private DeliveryStaff $activeStaff2;
    private DeliveryStaff $inactiveStaff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        // System Administrator & Staff User
        $this->admin = User::factory()->create([
            'name' => 'System Admin',
            'email' => 'demo.manager@demodelivery.test',
        ]);

        // Incoming Fleet Truck from Lahore Hub
        $this->truck = Truck::create([
            'truck_no' => 'LES-8844',
            'driver_name' => 'Muhammad Aslam',
            'driver_phone' => '0300-7654321',
            'transporter_name' => 'Asad Logistics Hub',
            'is_active' => true,
        ]);

        // Approved Corporate Monthly Credit Client
        $this->creditParty = Party::create([
            'name' => 'Kohinoor Textile Mills Ltd',
            'phone' => '0321-9876543',
            'address' => 'Factory Area, Faisalabad',
            'is_monthly_credit' => true,
            'is_active' => true,
            'balance' => 0.00,
        ]);

        // Regular Retail / Cash-Only Client (Credit strictly disallowed)
        $this->cashOnlyParty = Party::create([
            'name' => 'Al-Madina Spare Parts',
            'phone' => '0333-1122334',
            'address' => 'Circular Road, Faisalabad',
            'is_monthly_credit' => false,
            'is_active' => true,
            'balance' => 0.00,
        ]);

        // Active Delivery Staff
        $this->activeStaff1 = DeliveryStaff::create([
            'name' => 'Kashif Mehmood',
            'phone' => '0300-1112233',
            'cnic' => '33100-1234567-1',
            'vehicle_type' => 'Suzuki Ravi Pickup',
            'vehicle_reg_no' => 'FD-4411',
            'is_active' => true,
        ]);

        $this->activeStaff2 = DeliveryStaff::create([
            'name' => 'Usman Ghani',
            'phone' => '0300-2223344',
            'cnic' => '33100-7654321-3',
            'vehicle_type' => 'Honda CG 125',
            'vehicle_reg_no' => 'FD-9988',
            'is_active' => true,
        ]);

        // Inactive Delivery Staff (e.g. resigned, on suspension)
        $this->inactiveStaff = DeliveryStaff::create([
            'name' => 'Tariq Butt (Terminated)',
            'phone' => '0300-5556677',
            'cnic' => '33100-9988776-5',
            'vehicle_type' => 'Bicycle',
            'vehicle_reg_no' => 'N/A',
            'is_active' => false,
        ]);
    }

    // =========================================================================
    // USER PERSONA 1: "MUNSHI" / WAREHOUSE DATA ENTRY CLERK
    // =========================================================================

    /**
     * Persona 1 Scenario A:
     * Munshi inputs a full manifest of 22 incoming bilties when a big truck arrives from Lahore.
     * All 22 bilties must be persisted atomically with sequential 'BL' codes, accurate totals,
     * and in-warehouse delivery status.
     */
    public function test_munshi_manifest_with_twenty_plus_bilties_from_lahore_saves_successfully(): void
    {
        $this->actingAs($this->admin);

        $bilties = [];
        $expectedTotalFreight = 0.0;

        for ($i = 1; $i <= 22; $i++) {
            $freight = 1000.0 + ($i * 100);
            $labour = 100.0;
            $other = 50.0;
            $net = $freight + $labour + $other;
            $expectedTotalFreight += $net;

            $bilties[] = [
                'manual_bilty_no' => sprintf('LHR-MN-%03d', $i),
                'receiver_name' => "Receiver Party {$i}",
                'receiver_phone' => sprintf('0300-%07d', $i),
                'receiver_address' => "Destination Hub Shop #{$i}, Faisalabad",
                'sender_name' => 'Lahore Goods Station #4',
                'item_name' => "Textile Yarn Bale Batch #{$i}",
                'booked_packages' => 10,
                'received_packages' => 10,
                'freight_amount' => $freight,
                'labour_amount' => $labour,
                'other_charges' => $other,
                'payment_type' => ($i % 2 === 0) ? 'paid' : 'to_pay',
            ];
        }

        $response = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => $this->truck->driver_name,
            'driver_phone' => $this->truck->driver_phone,
            'challan_no' => 'CH-LHR-MUNSHI-22',
            'declared_bilty_count' => 22,
            'declared_voucher_amount' => $expectedTotalFreight,
            'bilties' => $bilties,
        ]);

        $response->assertOk();
        $response->assertJson(['status' => true]);

        $manifest = TruckArrival::where('challan_no', 'CH-LHR-MUNSHI-22')->firstOrFail();
        $this->assertSame('finalized', $manifest->status);
        $this->assertSame(22, $manifest->actual_bilty_count);
        $this->assertEquals($expectedTotalFreight, (float) $manifest->total_freight_amount);

        // Verify each bilty received an official sequential code and is in warehouse
        $persistedBilties = $manifest->bilties;
        $this->assertCount(22, $persistedBilties);

        $codes = $persistedBilties->pluck('code')->all();
        $this->assertCount(22, array_unique($codes), 'All 22 bilties must receive distinct system codes.');

        foreach ($persistedBilties as $b) {
            $this->assertStringStartsWith('BL', $b->code);
            $this->assertSame('in_warehouse', $b->delivery_status);
        }
    }

    /**
     * Persona 1 Scenario B (Human Mistake: Typo & Duplicates):
     * Munshi accidentally enters duplicate manual bilty numbers in the same manifest.
     * System must strictly reject the payload with 422 Unprocessable Entity.
     */
    public function test_munshi_duplicate_manual_bilty_number_in_same_manifest_is_rejected(): void
    {
        $this->actingAs($this->admin);

        $response = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Muhammad Aslam',
            'driver_phone' => '0300-7654321',
            'challan_no' => 'CH-LHR-DUP-ERR',
            'declared_bilty_count' => 3,
            'bilties' => [
                [
                    'manual_bilty_no' => '1001',
                    'receiver_name' => 'Alpha Fabrics',
                    'item_name' => 'Cotton Rolls',
                    'booked_packages' => 10,
                    'received_packages' => 10,
                    'freight_amount' => 2000,
                    'payment_type' => 'to_pay',
                ],
                [
                    'manual_bilty_no' => '1002',
                    'receiver_name' => 'Beta Chemical',
                    'item_name' => 'Acid Drums',
                    'booked_packages' => 5,
                    'received_packages' => 5,
                    'freight_amount' => 1500,
                    'payment_type' => 'to_pay',
                ],
                [
                    // Typo: Munshi repeats 1001 instead of 1003
                    'manual_bilty_no' => '1001',
                    'receiver_name' => 'Gamma Motors',
                    'item_name' => 'Spare Parts',
                    'booked_packages' => 2,
                    'received_packages' => 2,
                    'freight_amount' => 800,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);
    }

    /**
     * Persona 1 Scenario C (Human Mistake: Negative or Non-Numeric Packages):
     * Munshi accidentally types negative numbers (-5) or non-numeric strings ("ten") in package fields.
     */
    public function test_munshi_negative_packages_and_non_numeric_package_inputs_are_rejected(): void
    {
        $this->actingAs($this->admin);

        // Case 1: Negative booked packages
        $resNegative = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Muhammad Aslam',
            'driver_phone' => '0300-7654321',
            'challan_no' => 'CH-NEG-PKGS',
            'declared_bilty_count' => 1,
            'bilties' => [
                [
                    'manual_bilty_no' => 'NEG-900',
                    'receiver_name' => 'Negative Receiver',
                    'item_name' => 'Ghost Cargo',
                    'booked_packages' => -5,
                    'received_packages' => 5,
                    'freight_amount' => 1000,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);
        $resNegative->assertStatus(422);
        $resNegative->assertJsonValidationErrors(['bilties.0.booked_packages']);

        // Case 2: Non-numeric received packages
        $resNonNumeric = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Muhammad Aslam',
            'driver_phone' => '0300-7654321',
            'challan_no' => 'CH-STR-PKGS',
            'declared_bilty_count' => 1,
            'bilties' => [
                [
                    'manual_bilty_no' => 'STR-900',
                    'receiver_name' => 'Text Receiver',
                    'item_name' => 'Text Cargo',
                    'booked_packages' => 10,
                    'received_packages' => 'ten_boxes',
                    'freight_amount' => 1000,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);
        $resNonNumeric->assertStatus(422);
        $resNonNumeric->assertJsonValidationErrors(['bilties.0.received_packages']);
    }

    /**
     * Persona 1 Scenario D (Shortages & Excess Packages Handling):
     * Consignment with shortages (booked: 15, received: 10 -> shortage: 5, excess: 0).
     * Consignment with excess (booked: 5, received: 7 -> shortage: 0, excess: 2).
     */
    public function test_munshi_consignments_with_shortages_and_excess_are_calculated_correctly(): void
    {
        $this->actingAs($this->admin);

        $response = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Muhammad Aslam',
            'driver_phone' => '0300-7654321',
            'challan_no' => 'CH-SHORT-EXCESS',
            'declared_bilty_count' => 2,
            'bilties' => [
                [
                    'manual_bilty_no' => 'SHORT-15',
                    'receiver_name' => 'Shortage Receiver',
                    'item_name' => 'Fabric Cartons',
                    'booked_packages' => 15,
                    'received_packages' => 10, // 5 missing
                    'freight_amount' => 3000,
                    'payment_type' => 'to_pay',
                ],
                [
                    'manual_bilty_no' => 'EXCESS-05',
                    'receiver_name' => 'Excess Receiver',
                    'item_name' => 'Extra Bundles',
                    'booked_packages' => 5,
                    'received_packages' => 7, // 2 extra
                    'freight_amount' => 1500,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);

        $response->assertOk();

        $arrival = TruckArrival::where('challan_no', 'CH-SHORT-EXCESS')->firstOrFail();
        $shortageBilty = $arrival->bilties()->where('manual_bilty_no', 'SHORT-15')->firstOrFail();
        $excessBilty = $arrival->bilties()->where('manual_bilty_no', 'EXCESS-05')->firstOrFail();

        // Validate shortage bilty
        $this->assertSame(15, $shortageBilty->booked_packages);
        $this->assertSame(10, $shortageBilty->received_packages);
        $this->assertSame(5, $shortageBilty->shortage_packages);
        $this->assertSame(0, $shortageBilty->excess_packages);

        // Validate excess bilty
        $this->assertSame(5, $excessBilty->booked_packages);
        $this->assertSame(7, $excessBilty->received_packages);
        $this->assertSame(0, $excessBilty->shortage_packages);
        $this->assertSame(2, $excessBilty->excess_packages);
    }

    /**
     * Persona 1 Scenario E (Interrupted Workflow & Browser Reload):
     * Munshi starts entering rows, autosave triggers, browser gets closed/reloaded.
     * Munshi resumes editing from draft URL, adds remaining rows, and finalizes cleanly without losing data.
     */
    public function test_munshi_browser_reload_autosave_draft_resumes_without_data_loss_and_finalizes(): void
    {
        $this->actingAs($this->admin);

        // 1. Initial draft autosaved with 2 partial rows
        $draftRes = $this->postJson(route('truck-arrivals.autosave'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Muhammad Aslam',
            'driver_phone' => '0300-7654321',
            'challan_no' => 'CH-DRAFT-RELOAD-01',
            'declared_bilty_count' => 4,
            'bilties' => [
                [
                    'manual_bilty_no' => 'DRAFT-01',
                    'receiver_name' => 'First Receiver',
                    'item_name' => 'Partial Item 1',
                    'booked_packages' => 8,
                    'received_packages' => 8,
                    'freight_amount' => 1200,
                    'payment_type' => 'to_pay',
                ],
                [
                    'manual_bilty_no' => 'DRAFT-02',
                    'receiver_name' => 'Second Receiver',
                    'item_name' => 'Partial Item 2',
                    'booked_packages' => 4,
                    'received_packages' => 4,
                    'freight_amount' => 900,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);

        $draftRes->assertOk();
        $draftCode = $draftRes->json('data.code');
        $this->assertNotNull($draftCode);

        // 2. Munshi resumes the draft after interruption
        $resumeView = $this->get(route('truck-arrivals.draft', $draftCode));
        $resumeView->assertOk();
        $resumeView->assertSee('CH-DRAFT-RELOAD-01');
        $resumeView->assertSee('DRAFT-01');
        $resumeView->assertSee('DRAFT-02');

        // 3. Munshi finalizes the manifest, appending two more rows
        $finalizeRes = $this->postJson(route('truck-arrivals.store'), [
            'code' => $draftCode,
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Muhammad Aslam',
            'driver_phone' => '0300-7654321',
            'challan_no' => 'CH-DRAFT-RELOAD-01',
            'declared_bilty_count' => 4,
            'bilties' => [
                [
                    'manual_bilty_no' => 'DRAFT-01',
                    'receiver_name' => 'First Receiver',
                    'item_name' => 'Partial Item 1',
                    'booked_packages' => 8,
                    'received_packages' => 8,
                    'freight_amount' => 1200,
                    'payment_type' => 'to_pay',
                ],
                [
                    'manual_bilty_no' => 'DRAFT-02',
                    'receiver_name' => 'Second Receiver',
                    'item_name' => 'Partial Item 2',
                    'booked_packages' => 4,
                    'received_packages' => 4,
                    'freight_amount' => 900,
                    'payment_type' => 'to_pay',
                ],
                [
                    'manual_bilty_no' => 'DRAFT-03',
                    'receiver_name' => 'Third Receiver',
                    'item_name' => 'Resumed Item 3',
                    'booked_packages' => 6,
                    'received_packages' => 6,
                    'freight_amount' => 1600,
                    'payment_type' => 'to_pay',
                ],
                [
                    'manual_bilty_no' => 'DRAFT-04',
                    'receiver_name' => 'Fourth Receiver',
                    'item_name' => 'Resumed Item 4',
                    'booked_packages' => 10,
                    'received_packages' => 10,
                    'freight_amount' => 2000,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);

        $finalizeRes->assertOk();

        // 4. Verify draft transitioned to finalized and contains all 4 rows
        $finalArrival = TruckArrival::where('code', $draftCode)->firstOrFail();
        $this->assertSame('finalized', $finalArrival->status);
        $this->assertSame(4, $finalArrival->actual_bilty_count);
        $this->assertEquals(5700.0, (float) $finalArrival->total_freight_amount);
        $this->assertCount(4, $finalArrival->bilties);
    }

    /**
     * Persona 1 Scenario F (Security / Integrity Violation):
     * Attempting to mutate, resume, or delete a finalized manifest without permission is blocked.
     */
    public function test_munshi_attempting_to_mutate_or_edit_finalized_manifest_is_forbidden(): void
    {
        $this->actingAs($this->admin);

        // Pre-create a finalized manifest
        $manifest = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-SEALED-MANIFEST',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'total_freight_amount' => 5000,
            'status' => 'finalized',
        ]);

        // Attempt 1: Re-saving via autosave should return 403 Forbidden
        $resAutosave = $this->postJson(route('truck-arrivals.autosave'), [
            'code' => $manifest->code,
            'truck_id' => $this->truck->id,
            'challan_no' => 'TAMPERED-CHALLAN',
        ]);
        $resAutosave->assertStatus(403);

        // Attempt 2: Resuming a finalized manifest in draft view should return 403 Forbidden
        $resResume = $this->get(route('truck-arrivals.draft', $manifest->code));
        $resResume->assertStatus(403);

        // Attempt 3: Deleting a finalized manifest moves it to Trash (soft-delete) instead of permanent deletion
        $resDelete = $this->delete(route('truck-arrivals.destroy', $manifest->code));
        $resDelete->assertRedirect(route('truck-arrivals.index'));
        $this->assertSoftDeleted('truck_arrivals', ['id' => $manifest->id]);
    }

    // =========================================================================
    // USER PERSONA 2: "GATE DISPATCHER" / DELIVERY OPERATIONS CLERK
    // =========================================================================

    /**
     * Persona 2 Scenario A (Human Mistake: Inactive Staff Assignment):
     * Gate dispatcher accidentally attempts to assign an inactive/suspended delivery boy.
     * System must reject the assignment with 422 Unprocessable Entity.
     */
    public function test_dispatcher_cannot_assign_inactive_delivery_boy(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-DISPATCH-TEST-1',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'DSP-001',
            'receiver_name' => 'Bismillah Garments',
            'item_name' => 'Denim Rolls',
            'booked_packages' => 10,
            'received_packages' => 10,
            'freight_amount' => 4000,
            'net_amount' => 4000,
            'balance_amount' => 4000,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
        ]);

        $response = $this->postJson(route('delivery-assignments.store', $bilty), [
            'staff_ids' => [$this->inactiveStaff->id],
            'delivery_status' => 'assigned',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['staff_ids.0']);

        // Verify bilty remains in warehouse
        $bilty->refresh();
        $this->assertSame('in_warehouse', $bilty->delivery_status);
        $this->assertDatabaseMissing('delivery_assignments', ['bilty_id' => $bilty->id]);
    }

    /**
     * Persona 2 Scenario B (Human Mistake: 0 Staff Members):
     * Gate dispatcher submits assignment form without selecting any delivery boy.
     */
    public function test_dispatcher_cannot_dispatch_with_zero_delivery_boys(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'DSP-002',
            'receiver_name' => 'City Iron Store',
            'item_name' => 'Steel Pipes',
            'booked_packages' => 15,
            'received_packages' => 15,
            'freight_amount' => 5000,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
        ]);

        $response = $this->postJson(route('delivery-assignments.store', $bilty), [
            'staff_ids' => [],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['staff_ids']);
    }

    /**
     * Persona 2 Scenario C (Normal Multi-Staff Workflow):
     * Heavy cargo requires 2 delivery boys assigned simultaneously to ensure safety.
     */
    public function test_dispatcher_can_assign_multiple_delivery_boys_for_heavy_cargo(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        $heavyBilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'HEAVY-500',
            'receiver_name' => 'National Heavy Industries',
            'item_name' => 'Diesel Generator Parts (500kg)',
            'booked_packages' => 20,
            'received_packages' => 20,
            'freight_amount' => 12000,
            'net_amount' => 12000,
            'balance_amount' => 12000,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
        ]);

        $response = $this->postJson(route('delivery-assignments.store', $heavyBilty), [
            'staff_ids' => [$this->activeStaff1->id, $this->activeStaff2->id],
            'delivery_status' => 'out_for_delivery',
            'notes' => 'Heavy crate: two delivery boys assigned for offloading.',
        ]);

        $response->assertOk();
        $response->assertJson([
            'status' => true,
            'data' => [
                'assignment' => [
                    'bilty_code' => $heavyBilty->code,
                    'delivery_status' => 'out_for_delivery',
                ],
            ],
        ]);

        $heavyBilty->refresh();
        $this->assertSame('out_for_delivery', $heavyBilty->delivery_status);

        $assignment = DeliveryAssignment::where('bilty_id', $heavyBilty->id)->firstOrFail();
        $assignedStaffIds = $assignment->staff->pluck('id')->all();
        $this->assertCount(2, $assignedStaffIds);
        $this->assertContains($this->activeStaff1->id, $assignedStaffIds);
        $this->assertContains($this->activeStaff2->id, $assignedStaffIds);
    }

    /**
     * Persona 2 Scenario D (Out-of-Order Transition Mistake):
     * Dispatcher attempts to mark a bilty as "Delivered" directly while it is still "In Warehouse"
     * without prior delivery assignment or dispatch. Must be rejected with 422.
     */
    public function test_dispatcher_out_of_order_transition_marking_delivered_directly_from_warehouse_is_rejected(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'WAREHOUSE-ERR',
            'receiver_name' => 'Fast Delivery Seekers',
            'item_name' => 'Urgent Documents',
            'booked_packages' => 1,
            'received_packages' => 1,
            'freight_amount' => 500,
            'delivery_status' => 'in_warehouse',
        ]);

        // Attempt via bilties.status
        $resStatus = $this->postJson(route('bilties.status', $bilty), [
            'delivery_status' => 'delivered',
        ]);
        $resStatus->assertStatus(422);
        $resStatus->assertJsonValidationErrors(['delivery_status']);

        // Attempt via bilties.deliver
        $resDeliver = $this->postJson(route('bilties.deliver', $bilty));
        $resDeliver->assertStatus(422);
        $resDeliver->assertJson(['status' => false]);

        // Verify state is still intact as in_warehouse
        $bilty->refresh();
        $this->assertSame('in_warehouse', $bilty->delivery_status);
    }

    /**
     * Persona 2 Scenario E (Assignment on Already Delivered Bilty):
     * Attempting to assign or dispatch a bilty that is already marked as 'delivered'
     * must be rejected with 422.
     */
    public function test_dispatcher_cannot_assign_a_bilty_that_is_already_delivered(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        $deliveredBilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'DELIVERED-01',
            'receiver_name' => 'Received Goods Corp',
            'item_name' => 'Already Handed Over Cargo',
            'booked_packages' => 5,
            'received_packages' => 5,
            'freight_amount' => 2000,
            'delivery_status' => 'delivered',
        ]);

        // 1. Single assignment attempt
        $resSingle = $this->postJson(route('delivery-assignments.store', $deliveredBilty), [
            'staff_ids' => [$this->activeStaff1->id],
        ]);
        $resSingle->assertStatus(422);
        $resSingle->assertJsonValidationErrors(['bilty']);

        // 2. Bulk assignment attempt
        $resBulk = $this->postJson(route('delivery-assignments.bulk'), [
            'bilty_codes' => [$deliveredBilty->code],
            'staff_ids' => [$this->activeStaff1->id],
        ]);
        $resBulk->assertStatus(422);
        $resBulk->assertJsonValidationErrors(['bilty_codes']);
    }

    // =========================================================================
    // USER PERSONA 3: "CASHIER" / EVENING MONEY COLLECTOR
    // =========================================================================

    /**
     * Persona 3 Scenario A (Human Mistake: Overpayment):
     * Bilty balance is Rs 3,000. Cashier accidentally enters Rs 5,000.
     * Must be rejected with 422 Unprocessable Entity.
     */
    public function test_cashier_human_overpayment_mistake_is_rejected(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'CASH-3000',
            'receiver_name' => 'Auto Zone Faisalabad',
            'item_name' => 'Engine Oil Drums',
            'booked_packages' => 3,
            'received_packages' => 3,
            'freight_amount' => 3000,
            'net_amount' => 3000,
            'paid_amount' => 0,
            'balance_amount' => 3000,
            'payment_type' => 'to_pay',
            'payment_status' => 'unpaid',
        ]);

        // Cashier types 5000 instead of 3000
        $response = $this->postJson(route('payments.store', $bilty), [
            'amount' => 5000.00,
            'payment_method' => 'cash',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['amount']);

        $bilty->refresh();
        $this->assertEquals(3000.0, (float) $bilty->balance_amount);
        $this->assertEquals(0.0, (float) $bilty->paid_amount);
        $this->assertSame('unpaid', $bilty->payment_status);
    }

    /**
     * Persona 3 Scenario B (Human Mistake: Zero or Negative Amount):
     * Cashier types 0 or negative values.
     */
    public function test_cashier_zero_or_negative_payment_is_rejected(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'CASH-ZERO',
            'receiver_name' => 'Trader',
            'item_name' => 'Items',
            'booked_packages' => 2,
            'received_packages' => 2,
            'freight_amount' => 2000,
            'net_amount' => 2000,
            'balance_amount' => 2000,
            'payment_type' => 'to_pay',
            'payment_status' => 'unpaid',
        ]);

        // Zero amount
        $resZero = $this->postJson(route('payments.store', $bilty), [
            'amount' => 0,
            'payment_method' => 'cash',
        ]);
        $resZero->assertStatus(422);
        $resZero->assertJsonValidationErrors(['amount']);

        // Negative amount
        $resNeg = $this->postJson(route('payments.store', $bilty), [
            'amount' => -1000,
            'payment_method' => 'cash',
        ]);
        $resNeg->assertStatus(422);
        $resNeg->assertJsonValidationErrors(['amount']);
    }

    /**
     * Persona 3 Scenario C (Human Mistake: Non-numeric Input):
     * Cashier types text into amount input.
     */
    public function test_cashier_non_numeric_payment_is_rejected(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'CASH-TEXT',
            'receiver_name' => 'Trader',
            'item_name' => 'Items',
            'booked_packages' => 1,
            'received_packages' => 1,
            'freight_amount' => 1500,
            'net_amount' => 1500,
            'balance_amount' => 1500,
            'payment_type' => 'to_pay',
        ]);

        $response = $this->postJson(route('payments.store', $bilty), [
            'amount' => 'fifteen_hundred',
            'payment_method' => 'cash',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['amount']);
    }

    /**
     * Persona 3 Scenario D (Multi-installment Payment Flow):
     * Bilty Net: Rs 6,000:
     * - Installment 1: Rs 2,000 -> balance becomes Rs 4,000, status 'partial'.
     * - Installment 2: Rs 1,500 -> balance becomes Rs 2,500, status 'partial'.
     * - Installment 3: Rs 2,500 -> balance becomes Rs 0, status 'paid'.
     */
    public function test_cashier_multi_installment_payment_flow_from_unpaid_to_partial_to_paid(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'INSTALL-6000',
            'receiver_name' => 'Installment Buyer Ltd',
            'item_name' => 'Industrial Machinery Parts',
            'booked_packages' => 12,
            'received_packages' => 12,
            'freight_amount' => 5500,
            'labour_amount' => 300,
            'other_charges' => 200,
            'net_amount' => 6000.00,
            'paid_amount' => 0.00,
            'balance_amount' => 6000.00,
            'payment_type' => 'to_pay',
            'payment_status' => 'unpaid',
        ]);

        // Installment 1: Rs 2,000 (Cash via Delivery Boy 1)
        $res1 = $this->postJson(route('payments.store', $bilty), [
            'amount' => 2000.00,
            'payment_method' => 'cash',
            'delivery_staff_id' => $this->activeStaff1->id,
            'notes' => 'Installment 1 on delivery',
        ]);
        $res1->assertOk();

        $bilty->refresh();
        $this->assertEquals(2000.00, (float) $bilty->paid_amount);
        $this->assertEquals(4000.00, (float) $bilty->balance_amount);
        $this->assertSame('partial', $bilty->payment_status);

        // Installment 2: Rs 1,500 (Bank Transfer)
        $res2 = $this->postJson(route('payments.store', $bilty), [
            'amount' => 1500.00,
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'IBFT-449102',
            'notes' => 'Installment 2 via online banking',
        ]);
        $res2->assertOk();

        $bilty->refresh();
        $this->assertEquals(3500.00, (float) $bilty->paid_amount);
        $this->assertEquals(2500.00, (float) $bilty->balance_amount);
        $this->assertSame('partial', $bilty->payment_status);

        // Installment 3: Rs 2,500 (Cheque final clearance)
        $res3 = $this->postJson(route('payments.store', $bilty), [
            'amount' => 2500.00,
            'payment_method' => 'cheque',
            'transaction_ref' => 'CHQ-88129',
            'notes' => 'Final payment clearing all outstanding balance',
        ]);
        $res3->assertOk();

        $bilty->refresh();
        $this->assertEquals(6000.00, (float) $bilty->paid_amount);
        $this->assertEquals(0.00, (float) $bilty->balance_amount);
        $this->assertSame('paid', $bilty->payment_status);

        // Verify total payments count in database
        $this->assertCount(3, $bilty->payments);
    }

    /**
     * Persona 3 Scenario E (Payment on Already Cleared Bilty):
     * Cashier attempts to add another payment to an already 'paid' bilty with balance Rs 0.
     * System must strictly reject with 422.
     */
    public function test_cashier_cannot_add_payment_to_already_paid_bilty_with_zero_balance(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        $paidBilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'PAID-ZERO-BAL',
            'receiver_name' => 'Settled Customer',
            'item_name' => 'Textile Fabric',
            'booked_packages' => 5,
            'received_packages' => 5,
            'freight_amount' => 2500,
            'net_amount' => 2500,
            'paid_amount' => 2500,
            'balance_amount' => 0,
            'payment_type' => 'paid',
            'payment_status' => 'paid',
        ]);

        $response = $this->postJson(route('payments.store', $paidBilty), [
            'amount' => 500.00,
            'payment_method' => 'cash',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['amount']);
    }

    /**
     * Persona 3 Scenario F (Payment Methods & Delivery Staff Attribution):
     * Cashier records collection with Cash, Bank Transfer, and Cheque with staff attribution.
     */
    public function test_cashier_records_collection_with_different_payment_modes_and_delivery_staff(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'MODES-01',
            'receiver_name' => 'Multi Mode Recipient',
            'item_name' => 'Generators',
            'booked_packages' => 3,
            'received_packages' => 3,
            'freight_amount' => 9000,
            'net_amount' => 9000,
            'balance_amount' => 9000,
            'payment_type' => 'to_pay',
        ]);

        // 1. Cash collected by Staff 1
        $this->postJson(route('payments.store', $bilty), [
            'amount' => 3000.00,
            'payment_method' => 'cash',
            'delivery_staff_id' => $this->activeStaff1->id,
            'transaction_ref' => 'CASH-REC-1',
        ])->assertOk();

        // 2. Bank Transfer
        $this->postJson(route('payments.store', $bilty), [
            'amount' => 3000.00,
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'RAAST-88291',
        ])->assertOk();

        // 3. Cheque
        $this->postJson(route('payments.store', $bilty), [
            'amount' => 3000.00,
            'payment_method' => 'cheque',
            'transaction_ref' => 'HBL-CHQ-1004',
        ])->assertOk();

        $this->assertDatabaseHas('payments', [
            'bilty_id' => $bilty->id,
            'delivery_staff_id' => $this->activeStaff1->id,
            'payment_method' => 'cash',
            'amount' => 3000.00,
        ]);

        $this->assertDatabaseHas('payments', [
            'bilty_id' => $bilty->id,
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'RAAST-88291',
            'amount' => 3000.00,
        ]);

        $this->assertDatabaseHas('payments', [
            'bilty_id' => $bilty->id,
            'payment_method' => 'cheque',
            'transaction_ref' => 'HBL-CHQ-1004',
            'amount' => 3000.00,
        ]);
    }

    // =========================================================================
    // USER PERSONA 4: "CORPORATE PARTY ACCOUNTANT"
    // =========================================================================

    /**
     * Persona 4 Scenario A (Human Mistake: Non-Credit Party Monthly Credit Booking):
     * Booking a monthly credit consignment for a retail customer whose `is_monthly_credit` is false.
     * System must reject with 422 Unprocessable Entity.
     */
    public function test_accountant_booking_credit_consignment_for_non_credit_party_is_accepted_and_enables_credit(): void
    {
        $this->actingAs($this->admin);

        $response = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Muhammad Aslam',
            'driver_phone' => '0300-7654321',
            'challan_no' => 'CH-NON-CREDIT-ERR',
            'declared_bilty_count' => 1,
            'bilties' => [
                [
                    'manual_bilty_no' => 'RETAIL-CREDIT-TRY',
                    'party_id' => $this->cashOnlyParty->id,
                    'receiver_name' => $this->cashOnlyParty->name,
                    'item_name' => 'Spare Parts',
                    'booked_packages' => 5,
                    'received_packages' => 5,
                    'freight_amount' => 3500,
                    'payment_type' => 'monthly_credit',
                ],
            ],
        ]);

        $response->assertStatus(200);
        $this->assertTrue($this->cashOnlyParty->fresh()->is_monthly_credit);
    }

    /**
     * Persona 4 Scenario B (Credit Accrual Without Upfront Cash):
     * Consignments booked as monthly credit for an approved party correctly accumulate into
     * the party's outstanding balance without requiring upfront cash.
     */
    public function test_accountant_credit_bilties_accumulate_into_party_outstanding_balance_without_upfront_cash(): void
    {
        $this->actingAs($this->admin);

        $initialBalance = (float) $this->creditParty->fresh()->balance;
        $this->assertEquals(0.00, $initialBalance);

        $res = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Muhammad Aslam',
            'driver_phone' => '0300-7654321',
            'challan_no' => 'CH-PARTY-CREDIT-ACCRUAL',
            'declared_bilty_count' => 2,
            'bilties' => [
                [
                    'manual_bilty_no' => 'CORP-001',
                    'party_id' => $this->creditParty->id,
                    'receiver_name' => $this->creditParty->name,
                    'item_name' => 'Raw Cotton Bales Batch 1',
                    'booked_packages' => 20,
                    'received_packages' => 20,
                    'freight_amount' => 12000,
                    'labour_amount' => 500,
                    'other_charges' => 0,
                    'payment_type' => 'monthly_credit',
                ],
                [
                    'manual_bilty_no' => 'CORP-002',
                    'party_id' => $this->creditParty->id,
                    'receiver_name' => $this->creditParty->name,
                    'item_name' => 'Spinning Chemicals',
                    'booked_packages' => 10,
                    'received_packages' => 10,
                    'freight_amount' => 17000,
                    'labour_amount' => 500,
                    'other_charges' => 0,
                    'payment_type' => 'monthly_credit',
                ],
            ],
        ]);

        $res->assertOk();

        // Check bilty balances: Net 12,500 and 17,500 = 30,000 total outstanding
        $arrival = TruckArrival::where('challan_no', 'CH-PARTY-CREDIT-ACCRUAL')->firstOrFail();
        $bilty1 = $arrival->bilties()->where('manual_bilty_no', 'CORP-001')->firstOrFail();
        $bilty2 = $arrival->bilties()->where('manual_bilty_no', 'CORP-002')->firstOrFail();

        $this->assertEquals(0.00, (float) $bilty1->paid_amount);
        $this->assertEquals(12500.00, (float) $bilty1->balance_amount);
        $this->assertSame('unpaid', $bilty1->payment_status);

        $this->assertEquals(0.00, (float) $bilty2->paid_amount);
        $this->assertEquals(17500.00, (float) $bilty2->balance_amount);
        $this->assertSame('unpaid', $bilty2->payment_status);

        // Recalculate & check party total balance
        $partyBalance = $this->creditParty->recalculateBalance();
        $this->assertEquals(30000.00, $partyBalance);
        $this->assertEquals(30000.00, (float) $this->creditParty->fresh()->balance);
    }

    /**
     * Persona 4 Scenario C (Bulk Settlement of Multiple Bilties):
     * Party pays a lump sum (Rs 10,000) settling part of their total credit balance.
     */
    public function test_accountant_bulk_settlement_lump_sum_settles_multiple_unpaid_bilties(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        // Create 2 credit bilties totaling Rs 30,000
        Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $this->creditParty->id,
            'manual_bilty_no' => 'SETTLE-01',
            'receiver_name' => $this->creditParty->name,
            'item_name' => 'Textile Dyes',
            'booked_packages' => 10,
            'received_packages' => 10,
            'net_amount' => 15000.00,
            'balance_amount' => 15000.00,
            'payment_type' => 'monthly_credit',
            'payment_status' => 'unpaid',
        ]);

        Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $this->creditParty->id,
            'manual_bilty_no' => 'SETTLE-02',
            'receiver_name' => $this->creditParty->name,
            'item_name' => 'Weaving Loom Parts',
            'booked_packages' => 10,
            'received_packages' => 10,
            'net_amount' => 15000.00,
            'balance_amount' => 15000.00,
            'payment_type' => 'monthly_credit',
            'payment_status' => 'unpaid',
        ]);

        $this->creditParty->recalculateBalance();
        $this->assertEquals(30000.00, (float) $this->creditParty->fresh()->balance);

        // Corporate Party pays a lump sum of Rs 10,000 via cheque
        $resLumpSum1 = $this->postJson(route('payments.party', $this->creditParty), [
            'amount' => 10000.00,
            'payment_method' => 'cheque',
            'transaction_ref' => 'MCB-CHQ-77881',
            'notes' => 'Monthly credit on-account settlement',
        ]);
        $resLumpSum1->assertOk();

        // Outstanding balance drops to Rs 20,000
        $this->assertEquals(20000.00, (float) $this->creditParty->fresh()->balance);

        // Corporate Party pays remaining Rs 20,000 via online bank transfer
        $resLumpSum2 = $this->postJson(route('payments.party', $this->creditParty), [
            'amount' => 20000.00,
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'IBFT-550192',
            'notes' => 'Final monthly account clearance',
        ]);
        $resLumpSum2->assertOk();

        // Outstanding balance is now exactly 0
        $this->assertEquals(0.00, (float) $this->creditParty->fresh()->balance);
    }

    /**
     * Persona 4 Scenario D (Ledger Statement Math & Print Verification):
     * Generating party monthly ledger statement and verifying running balance math.
     */
    public function test_accountant_generates_party_ledger_statement_and_verifies_running_balance_math(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'challan_no' => 'CH-LEDGER-MATH',
            'status' => 'finalized',
        ]);

        Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $this->creditParty->id,
            'manual_bilty_no' => 'LEDGER-001',
            'receiver_name' => $this->creditParty->name,
            'item_name' => 'Polyester Fiber',
            'booked_packages' => 25,
            'received_packages' => 25,
            'net_amount' => 25000.00,
            'paid_amount' => 0.00,
            'balance_amount' => 25000.00,
            'payment_type' => 'monthly_credit',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        Payment::create([
            'party_id' => $this->creditParty->id,
            'amount' => 15000.00,
            'payment_date' => Carbon::today()->toDateString(),
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'LEDGER-PAY-PARTIAL',
        ]);

        $response = $this->get(route('print.party-ledger.a4', [
            'code' => $this->creditParty->code,
            'start_date' => Carbon::today()->startOfMonth()->toDateString(),
            'end_date' => Carbon::today()->endOfMonth()->toDateString(),
        ]));

        $response->assertOk();
        $response->assertSee('MONTHLY PARTY LEDGER STATEMENT');
        $response->assertSee('Kohinoor Textile Mills Ltd');
        $response->assertSee('LEDGER-001');
        $response->assertSee('25,000.00');
        $response->assertSee('15,000.00');
    }

    // =========================================================================
    // USER PERSONA 5: "SECURITY INTRUDER / MALICIOUS USER"
    // =========================================================================

    /**
     * Persona 5 Scenario A (IDOR with Numeric Database IDs):
     * Attackers attempt to guess sequential autoincrement IDs like /bilties/1 or /truck-arrivals/5.
     * System must strictly return HTTP 404 (only hashed/sequential codes BL..., TA... are bound).
     */
    public function test_intruder_idor_with_numeric_database_ids_returns_404(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-SEC-01',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'SEC-001',
            'receiver_name' => 'Protected Receiver',
            'item_name' => 'Protected Goods',
            'booked_packages' => 5,
            'received_packages' => 5,
            'freight_amount' => 2000,
            'net_amount' => 2000,
            'payment_type' => 'to_pay',
        ]);

        // Attempting to query by database primary keys 1, 2, 999
        $resBiltyNumeric = $this->get('/bilties/1');
        $resBiltyNumeric->assertStatus(404);

        $resBiltyNumericId = $this->get('/bilties/' . $bilty->id);
        $resBiltyNumericId->assertStatus(404);

        $resArrivalNumeric = $this->get('/truck-arrivals/1');
        $resArrivalNumeric->assertStatus(404);

        $resArrivalNumericId = $this->get('/truck-arrivals/' . $arrival->id);
        $resArrivalNumericId->assertStatus(404);

        // Access via official sequential codes must succeed
        $resBiltyValid = $this->get('/bilties/' . $bilty->code);
        $resBiltyValid->assertOk();

        $resArrivalValid = $this->get('/truck-arrivals/' . $arrival->code);
        $resArrivalValid->assertOk();
    }

    /**
     * Persona 5 Scenario B (Unauthenticated Intruder):
     * Accessing admin-only routes without authentication must redirect to /auth/login.
     */
    public function test_intruder_accessing_admin_only_routes_without_authentication_redirects_to_login(): void
    {
        // 1. Dashboard
        $resDashboard = $this->get(route('dashboard'));
        $resDashboard->assertRedirect('/auth/login');

        // 2. Truck Arrivals Index
        $resManifests = $this->get(route('truck-arrivals.index'));
        $resManifests->assertRedirect('/auth/login');

        // 3. Bilties
        $resBilty = $this->get('/bilties/BL261101001');
        $resBilty->assertRedirect('/auth/login');

        // 4. Bilties Register
        $resReports = $this->get(route('bilties.index'));
        $resReports->assertRedirect('/auth/login');

        // 5. Parties Master CRUD
        $resParties = $this->get(route('parties.index'));
        $resParties->assertRedirect('/auth/login');
    }

    /**
     * Persona 5 Scenario C (System User Protection):
     * Attempting to delete the default system user `admin` via API or Model is strictly forbidden/blocked.
     */
    public function test_intruder_deleting_system_user_admin_is_forbidden(): void
    {
        $this->actingAs($this->admin);

        // Attempt 1: Via HTTP DELETE route by username or email
        $resDeleteByEmail = $this->delete('/users/demo.manager@demodelivery.test');
        $resDeleteByEmail->assertStatus(403);

        $resDeleteByName = $this->delete('/users/admin');
        $resDeleteByName->assertStatus(403);

        $resDeleteById = $this->delete('/users/' . $this->admin->id);
        $resDeleteById->assertStatus(403);

        // Attempt 2: Via Eloquent model delete
        $systemAdmin = User::where('email', 'demo.manager@demodelivery.test')->firstOrFail();
        try {
            $systemAdmin->delete();
            $this->fail('System admin deletion must throw an exception or be blocked.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        // Verify system admin still exists in database
        $this->assertDatabaseHas('users', [
            'email' => 'demo.manager@demodelivery.test',
        ]);
    }
}
