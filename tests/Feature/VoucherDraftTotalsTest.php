<?php

namespace Tests\Feature;

use App\Models\Bilty;
use App\Models\TruckArrival;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherDraftTotalsTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_autosave_does_not_change_party_credit_or_existing_balance(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $party = \App\Models\Party::factory()->create(['is_monthly_credit' => false, 'balance' => 125]);
        $this->postJson(route('truck-arrivals.autosave'), [
            'challan_no' => 'DRAFT-123',
            'bilties' => [[
                'manual_bilty_no' => '123', 'party_id' => $party->id, 'receiver_name' => 'Draft customer',
                'payment_type' => 'monthly_credit', 'freight_amount' => 900, 'booked_packages' => 1,
            ]],
        ])->assertOk();
        $draft = TruckArrival::where('status', 'draft')->firstOrFail();
        $this->assertCount(1, $draft->bilties);
        $this->assertCount(0, $party->bilties);
        $this->assertFalse($party->refresh()->is_monthly_credit);
        $this->assertEquals(125, $party->balance);
    }

    public function test_drafts_remain_editable_but_do_not_contribute_to_register_and_dashboard(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach ([['paid', 73550, 4900], ['draft', 150, 40], ['draft', 300, 60]] as [$status, $amount, $labour]) {
            $arrival = TruckArrival::factory()->create([
                'status' => $status, 'total_freight_amount' => $amount, 'challan_no' => 'TEST-'.$amount,
            ]);
            Bilty::factory()->create([
                'truck_arrival_id' => $arrival->id, 'freight_amount' => $amount - $labour,
                'labour_amount' => $labour, 'other_charges' => 0, 'net_amount' => $amount,
                'balance_amount' => $amount,
            ]);
        }
        $paid = TruckArrival::where('status', 'paid')->firstOrFail();
        $this->postJson(route('truck-arrivals.autosave'), ['code' => $paid->code])->assertForbidden();
        $this->assertSame('paid', $paid->fresh()->status);
        $index = route('truck-arrivals.index');
        $this->get($index.'?per_page=1')->assertOk()
            ->assertViewHas('manifests', fn ($rows) => $rows->total() === 3)
            ->assertViewHas('postedVoucherCount', 1)
            ->assertViewHas('totalInwardFreightSum', 73550)
            ->assertViewHas('totalLabourSum', 4900)
            ->assertViewHas('totalNetSum', 73550);

        $this->get($index.'?status=draft')->assertOk()->assertSee('Complete Draft')
            ->assertViewHas('postedVoucherCount', 0)->assertViewHas('totalNetSum', 0)
            ->assertViewHas('totalLabourSum', 0)->assertViewHas('totalInwardFreightSum', 0);
        $this->get($index.'?status=finalized')->assertOk()->assertSee('TEST-73550')->assertDontSee('TEST-300');
        $this->get(route('print.reports.truck-arrivals', ['search' => 'TEST-']))->assertOk()
            ->assertSee('TEST-73550')->assertDontSee('TEST-150')->assertDontSee('TEST-300');
        $this->get(route('dashboard'))->assertOk()->assertViewHas('todayTrucksCount', 1)
            ->assertViewHas('todayBiltyCount', 1)->assertViewHas('totalCredit', 73550);

        $draftBilty = $arrival->bilties()->firstOrFail();
        $this->get('/bilties')->assertOk()->assertViewHas('totalCount', 1)
            ->assertViewHas('totalNetAmount', 73550)->assertViewHas('totalBalanceAmount', 73550);
        $this->get('/payments/create')->assertOk()->assertViewHas('unpaidBilties', fn ($rows) => $rows->count() === 1);
        $this->get('/print/reports/bilty-register')->assertOk()
            ->assertViewHas('bilties', fn ($rows) => $rows->count() === 1 && !$rows->contains($draftBilty));
        $this->assertCount(1, (new \App\Exports\BiltyRegisterExport())->collection());
        $this->get('/print/bilty/a4/'.$draftBilty->code)->assertNotFound();
        $this->get('/print/voucher/bilties/a4/'.$arrival->code)->assertNotFound();
        $this->get('/print/truck-arrival/driver/'.$arrival->challan_no)->assertNotFound();
        $this->postJson('/bilties/'.$draftBilty->code.'/payments', ['amount' => 100, 'payment_method' => 'cash'])
            ->assertNotFound();
        $this->postJson('/payments', [
            'bilty_ids' => [$paid->bilties()->firstOrFail()->id, $draftBilty->id],
            'amount' => 100, 'payment_method' => 'cash',
        ])->assertUnprocessable()->assertJsonValidationErrors('bilty_ids');
        $this->assertDatabaseCount('payments', 0);

        $arrival->update(['status' => 'finalized']);
        $this->get('/bilties')->assertOk()->assertViewHas('totalCount', 2)->assertViewHas('totalNetAmount', 73850);
        $this->assertCount(2, (new \App\Exports\BiltyRegisterExport())->collection());
        $this->get($index)->assertOk()->assertViewHas('postedVoucherCount', 2)
            ->assertViewHas('totalNetSum', 73850)->assertViewHas('totalLabourSum', 4960);
    }
}
