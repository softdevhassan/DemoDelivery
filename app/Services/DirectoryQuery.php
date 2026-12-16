<?php

namespace App\Services;

use App\Models\Party;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class DirectoryQuery
{
    public static function parties(Request $request): Builder
    {
        $query = Party::query();

        // Search filter across name, phone, address, and code
        $search = trim((string) ($request->input('search') ?? $request->input('q') ?? ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        // Account type filter: monthly credit vs COD
        if ($request->filled('type')) {
            if ($request->input('type') === 'monthly_credit') {
                $query->where('is_monthly_credit', true);
            } elseif ($request->input('type') === 'cod') {
                $query->where('is_monthly_credit', false);
            }
        }

        // Status filter
        if ($request->filled('status')) {
            if ($request->input('status') === 'active') {
                $query->where('is_active', true);
            } elseif ($request->input('status') === 'inactive') {
                $query->where('is_active', false);
            }
        }

        // Registration date filter
        $fromDate = $request->input('from_date') ?? $request->input('date_from');
        if ($fromDate) {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        $toDate = $request->input('to_date') ?? $request->input('date_to');
        if ($toDate) {
            $query->whereDate('created_at', '<=', $toDate);
        }

        return $query;
    }

    public static function vendors(Request $request): Builder
    {
        $search = trim((string) ($request->input('q') ?? $request->input('search') ?? ''));
        $query = Vendor::query()->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        return $query;
    }
}
