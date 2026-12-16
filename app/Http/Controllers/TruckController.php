<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\TruckRequest;
use App\Models\Truck;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TruckController extends Controller
{
    /**
     * Display a listing of trucks with search and status filtering.
     */
    public function index(Request $request): View
    {
        $query = Truck::query();

        // Search filter across truck number, driver, phone, and transporter
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('truck_no', 'like', "%{$search}%")
                    ->orWhere('driver_name', 'like', "%{$search}%")
                    ->orWhere('driver_phone', 'like', "%{$search}%")
                    ->orWhere('transporter_name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        // Status filter: active, inactive, or all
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

        $trucks = $query->latest()->paginate((int) $request->input('per_page', 100))->withQueryString();

        $stats = [
            'total' => Truck::count(),
            'active' => Truck::where('is_active', true)->count(),
            'inactive' => Truck::where('is_active', false)->count(),
        ];

        return view('trucks.index', compact('trucks', 'stats'));
    }

    /**
     * Show the form for creating a new truck.
     */
    public function create(): View
    {
        return view('trucks.create');
    }

    /**
     * Store a newly created truck in storage.
     */
    public function store(TruckRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if (!isset($data['is_active'])) {
            $data['is_active'] = true;
        }

        $truck = Truck::create($data);

        return redirect()->route('trucks.index')
            ->with('success', "Truck {$truck->truck_no} registered ({$truck->code}).");
    }

    /**
     * Show the form for editing the specified truck.
     */
    public function edit(Truck $truck): View
    {
        return view('trucks.edit', compact('truck'));
    }

    /**
     * Update the specified truck in storage.
     */
    public function update(TruckRequest $request, Truck $truck): RedirectResponse
    {
        $truck->update($request->validated());

        return redirect()->route('trucks.index')
            ->with('success', "Truck {$truck->truck_no} updated.");
    }

    /**
     * Remove the specified truck from storage.
     */
    public function destroy(Truck $truck): RedirectResponse
    {
        if ($truck->arrivals()->exists()) {
            return redirect()->route('trucks.index')
                ->with('error', "Cannot delete {$truck->truck_no} as it is linked to inward arrivals. Deactivate it instead.");
        }

        $truckNumber = $truck->truck_no;
        $truck->delete();

        return redirect()->route('trucks.index')
            ->with('success', "Truck {$truckNumber} deleted.");
    }

    /**
     * Toggle truck active/inactive status.
     */
    public function toggleStatus(Truck $truck): RedirectResponse
    {
        $truck->is_active = !$truck->is_active;
        $truck->save();

        $statusLabel = $truck->is_active ? 'activated' : 'deactivated';

        return redirect()->back()
            ->with('success', "Truck {$truck->truck_no} {$statusLabel}.");
    }

    /**
     * Show the specified truck (Trucks have no dedicated show view; return 404 for numeric id probing).
     */
    public function show(): never
    {
        abort(404);
    }
}
