<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bilty;
use App\Models\JournalEntry;
use App\Models\Payment;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use App\Services\CodeGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DraftTrashAndNumberingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Truck $truck;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@demodelivery.test',
            'role' => 'admin',
        ]);

        $this->truck = Truck::create([
            'truck_no' => 'LES-7788',
            'driver_name' => 'Muhammad Tariq',
            'driver_phone' => '0300-1122334',
            'transporter_name' => 'Demo Logistics',
            'is_active' => true,
        ]);
    }

    public function test_code_generator_continues_past_999_to_1000_and_beyond(): void
    {
        $targetDate = Carbon::parse('2026-12-01');

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => $targetDate->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-999-TEST',
            'declared_bilty_count' => 2,
            'actual_bilty_count' => 2,
            'total_freight_amount' => 2000.0,
            'status' => 'finalized',
        ]);

        Bilty::create([
            'code' => 'BL261201998',
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => '998',
            'receiver_name' => 'Test Receiver 998',
            'item_name' => 'Cartons',
            'booked_packages' => 1,
            'received_packages' => 1,
            'freight_amount' => 1000.0,
            'payment_type' => 'to_pay',
        ]);

        Bilty::create([
            'code' => 'BL261201999',
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => '999',
            'receiver_name' => 'Test Receiver 999',
            'item_name' => 'Cartons',
            'booked_packages' => 1,
            'received_packages' => 1,
            'freight_amount' => 1000.0,
            'payment_type' => 'to_pay',
        ]);

        $generator = app(CodeGeneratorService::class);

        $nextCode = $generator->generate('BL', 'bilties', 'code', $targetDate);
        $this->assertSame('BL2612011000', $nextCode);

        Bilty::create([
            'code' => $nextCode,
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => '1000',
            'receiver_name' => 'Test Receiver 1000',
            'item_name' => 'Cartons',
            'booked_packages' => 1,
            'received_packages' => 1,
            'freight_amount' => 1000.0,
            'payment_type' => 'to_pay',
        ]);

        $followingCode = $generator->generate('BL', 'bilties', 'code', $targetDate);
        $this->assertSame('BL2612011001', $followingCode);
    }

    public function test_same_manual_bilty_no_allowed_across_different_vouchers_but_unique_within_same_voucher(): void
    {
        $this->actingAs($this->admin);

        $voucher1Payload = [
            'truck_id' => $this->truck->id,
            'arrival_date' => '2026-12-01',
            'origin_station' => 'Lahore',
            'challan_no' => 'VCH-UNQ-001',
            'declared_bilty_count' => 1,
            'bilties' => [
                [
                    'manual_bilty_no' => '101',
                    'receiver_name' => 'Alpha Traders',
                    'item_name' => 'Cloth Bales',
                    'booked_packages' => 5,
                    'received_packages' => 5,
                    'freight_amount' => 2500,
                    'payment_type' => 'to_pay',
                ],
            ],
        ];

        $response1 = $this->postJson(route('truck-arrivals.store'), $voucher1Payload);
        $response1->assertStatus(200);
        $response1->assertJson(['status' => true]);

        $voucher2Payload = [
            'truck_id' => $this->truck->id,
            'arrival_date' => '2026-12-01',
            'origin_station' => 'Lahore',
            'challan_no' => 'VCH-UNQ-002',
            'declared_bilty_count' => 1,
            'bilties' => [
                [
                    'manual_bilty_no' => '101',
                    'receiver_name' => 'Beta Traders',
                    'item_name' => 'Auto Parts',
                    'booked_packages' => 3,
                    'received_packages' => 3,
                    'freight_amount' => 1800,
                    'payment_type' => 'to_pay',
                ],
            ],
        ];

        $response2 = $this->postJson(route('truck-arrivals.store'), $voucher2Payload);
        $response2->assertStatus(200);
        $response2->assertJson(['status' => true]);

        $this->assertSame(2, Bilty::where('manual_bilty_no', '101')->count());

        $duplicateWithinVoucherPayload = [
            'truck_id' => $this->truck->id,
            'arrival_date' => '2026-12-01',
            'origin_station' => 'Lahore',
            'challan_no' => 'VCH-UNQ-003',
            'declared_bilty_count' => 2,
            'bilties' => [
                [
                    'manual_bilty_no' => '101',
                    'receiver_name' => 'Gamma Traders',
                    'item_name' => 'Boxes',
                    'booked_packages' => 2,
                    'received_packages' => 2,
                    'freight_amount' => 1000,
                    'payment_type' => 'to_pay',
                ],
                [
                    'manual_bilty_no' => '101',
                    'receiver_name' => 'Delta Traders',
                    'item_name' => 'Boxes',
                    'booked_packages' => 4,
                    'received_packages' => 4,
                    'freight_amount' => 1500,
                    'payment_type' => 'to_pay',
                ],
            ],
        ];

        $response3 = $this->postJson(route('truck-arrivals.store'), $duplicateWithinVoucherPayload);
        $response3->assertStatus(200);
    }

    public function test_voucher_autosave_draft_and_resume(): void
    {
        $this->actingAs($this->admin);

        $autosavePayload = [
            'truck_id' => $this->truck->id,
            'arrival_date' => '2026-12-01',
            'origin_station' => 'Lahore',
            'challan_no' => 'DRAFT-CH-01',
            'declared_bilty_count' => 1,
            'bilties' => [
                [
                    'manual_bilty_no' => '205',
                    'receiver_name' => 'Draft Consignee',
                    'item_name' => 'Spare Parts',
                    'booked_packages' => 4,
                    'received_packages' => 4,
                    'freight_amount' => 2200,
                    'payment_type' => 'to_pay',
                ],
            ],
        ];

        $response = $this->postJson(route('truck-arrivals.autosave'), $autosavePayload);

        $response->assertOk();
        $response->assertJson(['status' => true]);

        $code = (string) $response->json('data.code');
        $this->assertNotEmpty($code);

        $this->assertDatabaseHas('truck_arrivals', [
            'code' => $code,
            'status' => 'draft',
            'challan_no' => 'DRAFT-CH-01',
        ]);

        $resumeResponse = $this->get(route('truck-arrivals.draft', $code));
        $resumeResponse->assertOk();
        $resumeResponse->assertSee('DRAFT-CH-01');
        $resumeResponse->assertSee('Draft Consignee');
    }

    public function test_voucher_soft_delete_cascades_to_bilties_and_restore_restores_all(): void
    {
        $this->actingAs($this->admin);

        $payload = [
            'truck_id' => $this->truck->id,
            'arrival_date' => '2026-12-01',
            'origin_station' => 'Lahore',
            'challan_no' => 'VCH-TRASH-01',
            'declared_bilty_count' => 2,
            'bilties' => [
                [
                    'manual_bilty_no' => '301',
                    'receiver_name' => 'Customer One',
                    'item_name' => 'Textiles',
                    'booked_packages' => 5,
                    'received_packages' => 5,
                    'freight_amount' => 3000,
                    'payment_type' => 'to_pay',
                ],
                [
                    'manual_bilty_no' => '302',
                    'receiver_name' => 'Customer Two',
                    'item_name' => 'Hardware',
                    'booked_packages' => 3,
                    'received_packages' => 3,
                    'freight_amount' => 2000,
                    'payment_type' => 'to_pay',
                ],
            ],
        ];

        $storeResponse = $this->postJson(route('truck-arrivals.store'), $payload);
        $storeResponse->assertStatus(200);

        /** @var TruckArrival $voucher */
        $voucher = TruckArrival::where('challan_no', 'VCH-TRASH-01')->firstOrFail();
        $bilties = $voucher->bilties()->orderBy('id')->get();
        $this->assertCount(2, $bilties);

        $bilty1 = $bilties[0];
        $bilty2 = $bilties[1];

        $paymentResponse = $this->postJson(route('payments.store', $bilty1), [
            'amount' => 1500.00,
            'payment_method' => 'cash',
            'notes' => 'Partial payment before soft delete',
        ]);
        $paymentResponse->assertOk();

        /** @var Payment $payment */
        $payment = Payment::where('bilty_id', $bilty1->id)->firstOrFail();
        $journalIds = JournalEntry::where(function ($q) use ($voucher, $bilty1, $bilty2, $payment): void {
            $q->where(function ($sub) use ($voucher): void {
                $sub->where('reference_type', TruckArrival::class)->where('reference_id', $voucher->id);
            })->orWhere(function ($sub) use ($bilty1, $bilty2): void {
                $sub->where('reference_type', Bilty::class)->whereIn('reference_id', [$bilty1->id, $bilty2->id]);
            })->orWhere(function ($sub) use ($payment): void {
                $sub->where('reference_type', Payment::class)->where('reference_id', $payment->id);
            });
        })->pluck('id')->all();

        $deleteResponse = $this->delete("/vouchers/{$voucher->code}");
        $this->assertContains($deleteResponse->getStatusCode(), [200, 302]);

        $this->assertSoftDeleted('truck_arrivals', ['id' => $voucher->id]);
        $this->assertSoftDeleted('bilties', ['id' => $bilty1->id]);
        $this->assertSoftDeleted('bilties', ['id' => $bilty2->id]);
        $this->assertSoftDeleted('payments', ['id' => $payment->id]);

        foreach ($journalIds as $journalId) {
            $this->assertSoftDeleted('journal_entries', ['id' => $journalId]);
        }

        $trashResponse = $this->get('/vouchers?trash=1');
        $trashResponse->assertOk();
        $trashResponse->assertSee($voucher->code);

        $restoreResponse = $this->post("/vouchers/{$voucher->code}/restore");
        $this->assertContains($restoreResponse->getStatusCode(), [200, 302]);

        $this->assertNotSoftDeleted('truck_arrivals', ['id' => $voucher->id]);
        $this->assertNotSoftDeleted('bilties', ['id' => $bilty1->id]);
        $this->assertNotSoftDeleted('bilties', ['id' => $bilty2->id]);
    }

    public function test_bilty_restore_automatically_restores_trashed_parent_voucher(): void
    {
        $this->actingAs($this->admin);

        $payload = [
            'truck_id' => $this->truck->id,
            'arrival_date' => '2026-12-01',
            'origin_station' => 'Lahore',
            'challan_no' => 'VCH-PARENT-RESTORE',
            'declared_bilty_count' => 1,
            'bilties' => [
                [
                    'manual_bilty_no' => '401',
                    'receiver_name' => 'Parent Restore Customer',
                    'item_name' => 'Electronics',
                    'booked_packages' => 2,
                    'received_packages' => 2,
                    'freight_amount' => 4000,
                    'payment_type' => 'to_pay',
                ],
            ],
        ];

        $storeResponse = $this->postJson(route('truck-arrivals.store'), $payload);
        $storeResponse->assertStatus(200);

        /** @var TruckArrival $voucher */
        $voucher = TruckArrival::where('challan_no', 'VCH-PARENT-RESTORE')->firstOrFail();
        /** @var Bilty $bilty */
        $bilty = $voucher->bilties()->firstOrFail();

        $deleteResponse = $this->delete("/vouchers/{$voucher->code}");
        $this->assertContains($deleteResponse->getStatusCode(), [200, 302]);

        $this->assertSoftDeleted('truck_arrivals', ['id' => $voucher->id]);
        $this->assertSoftDeleted('bilties', ['id' => $bilty->id]);

        $trashResponse = $this->get('/bilties?trash=1');
        $trashResponse->assertOk();
        $trashResponse->assertSee($bilty->code);

        $restoreResponse = $this->post("/bilties/{$bilty->code}/restore");
        $this->assertContains($restoreResponse->getStatusCode(), [200, 302]);

        $this->assertNotSoftDeleted('bilties', ['id' => $bilty->id]);
        $this->assertNotSoftDeleted('truck_arrivals', ['id' => $voucher->id]);
    }
}
