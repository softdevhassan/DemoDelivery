<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\BiltyStatusRequest;
use App\Http\Requests\BulkBiltyStatusRequest;
use App\Models\Bilty;
use App\Models\DeliveryStaff;
use App\Models\JournalEntry;
use App\Models\Party;
use App\Models\TruckArrival;
use App\Services\AccountingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BiltyController extends Controller
{
    /**
     * Update delivery status of a bilty consignment.
     */
    public function updateStatus(BiltyStatusRequest $request, Bilty $bilty): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $newStatus = $validated['delivery_status'];

        DB::transaction(function () use ($bilty, $newStatus, $validated): void {
            $bilty->delivery_status = $newStatus;
            $bilty->save();

            // If status is marked delivered, mark completion time on active assignment
            if ($newStatus === 'delivered') {
                $latestAssignment = $bilty->deliveryAssignments()->latest('id')->first();
                if ($latestAssignment && empty($latestAssignment->completed_at)) {
                    $latestAssignment->completed_at = Carbon::now();
                    $latestAssignment->status = 'delivered';
                    if (! empty($validated['notes'])) {
                        $latestAssignment->notes = ($latestAssignment->notes ? $latestAssignment->notes."\n" : '').$validated['notes'];
                    }
                    $latestAssignment->save();
                }
            }
        });

        $message = sprintf(
            'Bilty #%s (%s) status updated to "%s".',
            $bilty->manual_bilty_no,
            $bilty->code,
            ucwords(str_replace('_', ' ', $newStatus))
        );

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => [
                    'code' => $bilty->code,
                    'bilty_code' => $bilty->code,
                    'manual_bilty_no' => $bilty->manual_bilty_no,
                    'delivery_status' => $bilty->delivery_status,
                ],
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Quick action to mark bilty as delivered directly.
     */
    public function markDelivered(Request $request, Bilty $bilty): RedirectResponse|JsonResponse
    {
        if ($bilty->delivery_status === 'in_warehouse' && $bilty->deliveryAssignments()->count() === 0) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Cannot mark consignment as Delivered directly from warehouse without prior dispatch or delivery assignment.',
                ], 422);
            }

            return back()->with('error', 'Cannot mark consignment as Delivered directly from warehouse without prior dispatch or delivery assignment.');
        }

        DB::transaction(function () use ($bilty): void {
            $bilty->delivery_status = 'delivered';
            $bilty->save();

            $latestAssignment = $bilty->deliveryAssignments()->latest('id')->first();
            if ($latestAssignment && empty($latestAssignment->completed_at)) {
                $latestAssignment->completed_at = Carbon::now();
                $latestAssignment->status = 'delivered';
                $latestAssignment->save();
            }
        });

        $message = sprintf('Bilty #%s (%s) marked as Delivered.', $bilty->manual_bilty_no, $bilty->code);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => [
                    'code' => $bilty->code,
                    'bilty_code' => $bilty->code,
                    'manual_bilty_no' => $bilty->manual_bilty_no,
                    'delivery_status' => 'delivered',
                ],
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Quick action to mark bilty as returned directly.
     */
    public function markReturned(Request $request, Bilty $bilty): RedirectResponse|JsonResponse
    {
        DB::transaction(function () use ($bilty): void {
            $bilty->delivery_status = 'returned';
            $bilty->save();

            $latestAssignment = $bilty->deliveryAssignments()->latest('id')->first();
            if ($latestAssignment) {
                $latestAssignment->status = 'failed';
                $latestAssignment->save();
            }
        });

        $message = sprintf('Bilty #%s (%s) marked as Returned.', $bilty->manual_bilty_no, $bilty->code);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => [
                    'code' => $bilty->code,
                    'bilty_code' => $bilty->code,
                    'manual_bilty_no' => $bilty->manual_bilty_no,
                    'delivery_status' => 'returned',
                ],
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Get bilty details JSON for modal or inspect, or display dedicated Bilty details view.
     */
    public function show(Request $request, Bilty $bilty): View|JsonResponse
    {
        $bilty->load([
            'truckArrival.truck',
            'party',
            'payments.deliveryStaff',
            'payments.receivedBy',
            'deliveryAssignments.staff',
            'siblingBilties.truckArrival.truck',
        ]);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'data' => $bilty,
            ]);
        }

        $allArrivals = collect([$bilty->truckArrival])
            ->concat($bilty->siblingBilties->pluck('truckArrival'))
            ->filter()
            ->unique('id');

        $activeStaff = DeliveryStaff::where('is_active', true)->orderBy('name')->get();

        return view('bilties.show', compact('bilty', 'allArrivals', 'activeStaff'));
    }

    /**
     * Bulk update delivery status across multiple bilties.
     */
    public function bulkStatus(BulkBiltyStatusRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $rawIds = $validated['bilty_ids'];
        $newStatus = $validated['status'];
        $remarks = $validated['remarks'] ?? null;

        $count = 0;

        DB::transaction(function () use ($rawIds, $newStatus, $remarks, &$count): void {
            $bilties = Bilty::where(function ($query) use ($rawIds): void {
                $query->whereIn('id', $rawIds)
                    ->orWhereIn('code', $rawIds);
            })->get();

            foreach ($bilties as $bilty) {
                $bilty->delivery_status = $newStatus;
                $bilty->save();
                $count++;

                if ($newStatus === 'delivered') {
                    $latestAssignment = $bilty->deliveryAssignments()->latest('id')->first();
                    if ($latestAssignment && empty($latestAssignment->completed_at)) {
                        $latestAssignment->completed_at = Carbon::now();
                        $latestAssignment->status = 'delivered';
                        if (! empty($remarks)) {
                            $latestAssignment->notes = ($latestAssignment->notes ? $latestAssignment->notes."\n" : '').$remarks;
                        }
                        $latestAssignment->save();
                    }
                }
            }
        });

        $message = "Updated {$count} bilties to {$newStatus}.";

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => [
                    'updated_count' => $count,
                    'delivery_status' => $newStatus,
                ],
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Record a consolidated bulk payment against selected bilties.
     */
    public function bulkPayment(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'bilty_ids' => ['required', 'array', 'min:1'],
            'bilty_ids.*' => ['required', 'integer', 'exists:bilties,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'in:cash,bank_transfer,cheque'],
            'payment_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        // Do not redistribute a mixed selection's payment onto the posted rows.
        Bilty::assertBillableIds($validated['bilty_ids']);
        $bilties = Bilty::whereIn('id', $validated['bilty_ids'])
            ->where('balance_amount', '>', 0)
            ->orderBy('id', 'asc')
            ->get();

        if ($bilties->isEmpty()) {
            $msg = 'Selected bilties are already fully paid.';
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['status' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $totalBalance = (float) $bilties->sum('balance_amount');
        if ((float) $validated['amount'] > $totalBalance) {
            $msg = sprintf(
                'Payment amount (Rs %s) cannot exceed the total outstanding balance of selected bilties (Rs %s).',
                number_format((float) $validated['amount'], 2),
                number_format($totalBalance, 2)
            );
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['status' => false, 'message' => $msg], 422);
            }
            return back()->withInput()->with('error', $msg);
        }

        $payment = app(\App\Services\PaymentService::class)->recordCollectivePayment(
            bilties: $bilties,
            data: $validated,
            userId: $request->user()?->id
        );

        $message = sprintf('Consolidated payment of Rs %s successfully recorded (Receipt #%s) across %d bilties.', number_format((float) $payment->amount, 2), $payment->code, count($bilties));

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => [
                    'amount_recorded' => (float) $payment->amount,
                    'payment_code' => $payment->code,
                ],
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Show form to edit an existing Bilty consignment (Admin only).
     */
    public function edit(Bilty $bilty): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Unauthorized. Only administrators can edit Bilties.');
        }

        $bilty->load(['truckArrival.truck', 'party']);

        $parties = Party::where('is_active', true)
            ->orWhere('id', $bilty->party_id)
            ->orderBy('name')
            ->get();

        return view('bilties.edit', [
            'bilty' => $bilty,
            'parties' => $parties,
        ]);
    }

    /**
     * Update an existing Bilty consignment (Admin only).
     */
    public function update(Request $request, Bilty $bilty): RedirectResponse
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Unauthorized. Only administrators can edit Bilties.');
        }

        $validated = $request->validate([
            'party_id' => ['nullable', 'exists:parties,id'],
            'manual_bilty_no' => ['required', 'string', 'max:50'],
            'receiver_name' => ['required', 'string', 'max:100'],
            'receiver_phone' => ['nullable', 'string', 'max:30'],
            'receiver_address' => ['nullable', 'string', 'max:255'],
            'sender_name' => ['nullable', 'string', 'max:100'],
            'item_name' => ['required', 'string', 'max:150'],
            'weight' => ['nullable', 'string', 'max:50'],
            'booked_packages' => ['required', 'integer', 'min:1'],
            'received_packages' => ['required', 'integer', 'min:0'],
            'freight_amount' => ['required', 'numeric', 'min:0'],
            'labour_amount' => ['nullable', 'numeric', 'min:0'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'payment_type' => ['required', 'in:to_pay,paid,credit'],
            'delivery_status' => ['required', 'in:in_warehouse,out_for_delivery,delivered,undelivered,returned,split_transit'],
            'payment_status' => ['required', 'in:unpaid,paid,partial,billed'],
        ]);

        DB::transaction(function () use ($bilty, $validated): void {
            $booked = (int) $validated['booked_packages'];
            $received = (int) $validated['received_packages'];
            $shortage = max(0, $booked - $received);

            $freight = (float) $validated['freight_amount'];
            $labour = (float) ($validated['labour_amount'] ?? 0.0);
            $other = (float) ($validated['other_charges'] ?? 0.0);
            $net = $freight + $labour + $other;

            $paid = (float) $bilty->paid_amount;
            if ($validated['payment_type'] === 'paid' && $paid === 0.0) {
                $paid = $net;
            }
            $balance = max(0.0, $net - $paid);

            $bilty->update([
                'party_id' => ! empty($validated['party_id']) ? (int) $validated['party_id'] : null,
                'manual_bilty_no' => $validated['manual_bilty_no'],
                'receiver_name' => $validated['receiver_name'],
                'receiver_phone' => $validated['receiver_phone'] ?? null,
                'receiver_address' => $validated['receiver_address'] ?? null,
                'sender_name' => $validated['sender_name'] ?? 'Lahore Hub',
                'item_name' => $validated['item_name'],
                'weight' => $validated['weight'] ?? null,
                'booked_packages' => $booked,
                'received_packages' => $received,
                'shortage_packages' => $shortage,
                'freight_amount' => $freight,
                'labour_amount' => $labour,
                'other_charges' => $other,
                'net_amount' => $net,
                'paid_amount' => $paid,
                'balance_amount' => $balance,
                'payment_type' => $validated['payment_type'],
                'delivery_status' => $validated['delivery_status'],
                'payment_status' => $validated['payment_status'],
            ]);

            // Recalculate parent manifest totals
            $manifest = $bilty->truckArrival;
            if ($manifest) {
                $manifest->total_freight_amount = (float) $manifest->bilties()->sum('freight_amount');
                $manifest->actual_bilty_count = (int) $manifest->bilties()->count();
                $manifest->save();
            }
        });

        return redirect()->route('bilties.show', $bilty->code)
            ->with('success', "Bilty {$bilty->code} (#{$bilty->manual_bilty_no}) updated successfully.");
    }

    /**
     * Soft delete a Bilty consignment and its exclusive payments/assignments (Admin only).
     */
    public function destroy(Bilty $bilty): RedirectResponse
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Unauthorized. Only administrators can delete Bilties.');
        }

        DB::transaction(function () use ($bilty): void {
            $accounting = app(AccountingService::class);

            foreach ($bilty->payments as $payment) {
                if ($payment->bilties()->count() <= 1) {
                    $je = JournalEntry::where('reference_type', 'payment')
                        ->where('reference_id', $payment->id)
                        ->first();
                    $accounting->softDeleteJournalEntry($je);
                    $payment->delete();
                }
            }

            $bilty->deliveryAssignments()->delete();

            $party = $bilty->party;
            $arrival = $bilty->truckArrival;

            $bilty->delete();

            $party?->recalculateBalance();
            $arrival?->recalculateSummary();
        });

        return redirect()->route('bilties.index')
            ->with('success', "Bilty #{$bilty->manual_bilty_no} moved to Trash.");
    }

    /**
     * Restore a soft-deleted Bilty consignment and its associated records (Admin only).
     */
    public function restore(string $code): RedirectResponse
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Unauthorized. Only administrators can restore Bilties.');
        }

        $bilty = Bilty::onlyTrashed()->where('code', $code)->firstOrFail();

        DB::transaction(function () use ($bilty): void {
            $accounting = app(AccountingService::class);

            $arrival = TruckArrival::withTrashed()->find($bilty->truck_arrival_id);
            if ($arrival && $arrival->trashed()) {
                $arrival->restore();

                if ($arrival->journal_entry_id) {
                    $accounting->restoreJournalEntry(
                        JournalEntry::withTrashed()->find($arrival->journal_entry_id)
                    );
                }

                foreach ($arrival->vendorPayments()->onlyTrashed()->get() as $vendorPayment) {
                    $vendorPayment->restore();
                    if ($vendorPayment->journal_entry_id) {
                        $accounting->restoreJournalEntry(
                            JournalEntry::withTrashed()->find($vendorPayment->journal_entry_id)
                        );
                    }
                }

                $arrival->vendor?->recalculateBalance();
            }

            $bilty->restore();
            $bilty->deliveryAssignments()->onlyTrashed()->get()->each->restore();

            foreach ($bilty->payments()->onlyTrashed()->get() as $payment) {
                $payment->restore();
                $je = JournalEntry::withTrashed()
                    ->where('reference_type', 'payment')
                    ->where('reference_id', $payment->id)
                    ->first();
                $accounting->restoreJournalEntry($je);
            }

            $bilty->recalculateFinancials();
            $bilty->party?->recalculateBalance();
            $arrival?->recalculateSummary();
        });

        return redirect()->route('bilties.index', ['trash' => 1])
            ->with('success', "Bilty #{$bilty->manual_bilty_no} restored.");
    }

    /**
     * Bulk restore selected trashed bilties (and their trashed parent vouchers).
     */
    public function bulkRestore(Request $request): RedirectResponse
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Unauthorized. Only administrators can restore Bilties.');
        }

        $validated = $request->validate([
            'bilty_ids' => ['required', 'array', 'min:1'],
            'bilty_ids.*' => ['required', 'integer'],
        ]);

        $trashed = Bilty::onlyTrashed()->whereIn('id', $validated['bilty_ids'])->get();
        $count = $trashed->count();

        DB::transaction(function () use ($trashed): void {
            $accounting = app(AccountingService::class);
            $arrivalsToRecalc = collect();

            foreach ($trashed as $bilty) {
                $arrival = TruckArrival::withTrashed()->find($bilty->truck_arrival_id);
                if ($arrival && $arrival->trashed()) {
                    $arrival->restore();
                    if ($arrival->journal_entry_id) {
                        $accounting->restoreJournalEntry(JournalEntry::withTrashed()->find($arrival->journal_entry_id));
                    }
                    foreach ($arrival->vendorPayments()->onlyTrashed()->get() as $vp) {
                        $vp->restore();
                        if ($vp->journal_entry_id) {
                            $accounting->restoreJournalEntry(JournalEntry::withTrashed()->find($vp->journal_entry_id));
                        }
                    }
                    $arrival->vendor?->recalculateBalance();
                }

                $bilty->restore();
                $bilty->deliveryAssignments()->onlyTrashed()->get()->each->restore();

                foreach ($bilty->payments()->onlyTrashed()->get() as $payment) {
                    $payment->restore();
                    $je = JournalEntry::withTrashed()
                        ->where('reference_type', 'payment')
                        ->where('reference_id', $payment->id)
                        ->first();
                    $accounting->restoreJournalEntry($je);
                }

                $bilty->recalculateFinancials();
                $bilty->party?->recalculateBalance();
                if ($arrival) {
                    $arrivalsToRecalc->put($arrival->id, $arrival);
                }
            }

            $arrivalsToRecalc->each->recalculateSummary();
        });

        return redirect()->route('bilties.index', ['trash' => 1])
            ->with('success', "{$count} " . ($count === 1 ? 'bilty' : 'bilties') . " restored.");
    }
}
