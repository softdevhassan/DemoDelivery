<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

final class BiltyRegisterFilters
{
    public static function apply(Builder $query, Request $request): void
    {
        $fromDate = $request->input('from_date') ?? $request->input('date_from');
        if ($fromDate) {
            $from = Carbon::parse((string) $fromDate)->startOfDay();
            $query->where(static function ($q) use ($from): void {
                $q->whereHas('truckArrival', static function ($tq) use ($from): void {
                    $tq->whereDate('arrival_date', '>=', $from);
                })->orWhere(static function ($sq) use ($from): void {
                    $sq->whereNull('truck_arrival_id')->whereDate('created_at', '>=', $from);
                });
            });
        }

        $toDate = $request->input('to_date') ?? $request->input('date_to');
        if ($toDate) {
            $to = Carbon::parse((string) $toDate)->endOfDay();
            $query->where(static function ($q) use ($to): void {
                $q->whereHas('truckArrival', static function ($tq) use ($to): void {
                    $tq->whereDate('arrival_date', '<=', $to);
                })->orWhere(static function ($sq) use ($to): void {
                    $sq->whereNull('truck_arrival_id')->whereDate('created_at', '<=', $to);
                });
            });
        }

        if ($request->filled('truck_id')) {
            $truckId = (int) $request->input('truck_id');
            $query->whereHas('truckArrival', static function ($q) use ($truckId): void {
                $q->where('truck_id', $truckId);
            });
        }

        if ($request->filled('party_id')) {
            if ($request->input('party_id') === 'walkin') {
                $query->whereNull('party_id');
            } else {
                $query->where('party_id', (int) $request->input('party_id'));
            }
        }

        if ($request->filled('manual_bilty_no')) {
            $query->where('manual_bilty_no', 'like', '%' . trim((string) $request->input('manual_bilty_no')) . '%');
        }

        if ($request->filled('challan_no')) {
            $challan = trim((string) $request->input('challan_no'));
            $query->whereHas('truckArrival', static function ($q) use ($challan): void {
                $q->where('challan_no', 'like', "%{$challan}%")
                    ->orWhere('code', 'like', "%{$challan}%");
            });
        }

        if ($request->filled('delivery_status') && $request->input('delivery_status') !== 'all') {
            $query->where('delivery_status', $request->input('delivery_status'));
        }

        if ($request->filled('payment_status') && $request->input('payment_status') !== 'all') {
            $query->where('payment_status', $request->input('payment_status'));
        }

        if ($request->filled('payment_type') && $request->input('payment_type') !== 'all') {
            $query->where('payment_type', $request->input('payment_type'));
        }

        if ($request->filled('delivery_staff_id')) {
            $staffId = (int) $request->input('delivery_staff_id');
            $query->whereHas('deliveryAssignments.staff', static function ($q) use ($staffId): void {
                $q->where('delivery_staff.id', $staffId);
            });
        }

        $search = trim((string) ($request->input('search') ?? $request->input('q') ?? ''));
        if ($search !== '') {
            $query->where(static function ($q) use ($search): void {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('manual_bilty_no', 'like', "%{$search}%")
                    ->orWhere('item_name', 'like', "%{$search}%")
                    ->orWhere('receiver_name', 'like', "%{$search}%")
                    ->orWhere('receiver_phone', 'like', "%{$search}%");
            });
        }
    }
}
