<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\DeliveryStaffRequest;
use App\Models\DeliveryStaff;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryStaffController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService
    ) {}
    /**
     * Display a listing of delivery staff with search and status filtering.
     */
    public function index(Request $request): View
    {
        $query = DeliveryStaff::query();

        // Search filter across name, phone, CNIC, and vehicle details
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('cnic', 'like', "%{$search}%")
                    ->orWhere('vehicle_type', 'like', "%{$search}%")
                    ->orWhere('vehicle_reg_no', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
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

        $staff = $query->latest()->paginate((int) $request->input('per_page', 100))->withQueryString();

        $stats = [
            'total' => DeliveryStaff::count(),
            'active' => DeliveryStaff::where('is_active', true)->count(),
            'inactive' => DeliveryStaff::where('is_active', false)->count(),
        ];

        return view('delivery-staff.index', compact('staff', 'stats'));
    }

    /**
     * Show the form for creating a new delivery staff member.
     */
    public function create(): View
    {
        return view('delivery-staff.create');
    }

    /**
     * Store a newly created delivery staff member in storage.
     */
    public function store(DeliveryStaffRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if (!isset($data['is_active'])) {
            $data['is_active'] = true;
        }

        $staff = DeliveryStaff::create($data);

        // Auto-create & link Account in Chart of Accounts
        $this->accountingService->ensureAccountForStaff($staff);

        return redirect()->route('delivery-staff.index')
            ->with('success', "Delivery staff {$staff->name} registered ({$staff->code}).");
    }

    /**
     * Show the form for editing the specified delivery staff member.
     */
    public function edit(DeliveryStaff $deliveryStaff): View
    {
        return view('delivery-staff.edit', ['staff' => $deliveryStaff]);
    }

    /**
     * Update the specified delivery staff member in storage.
     */
    public function update(DeliveryStaffRequest $request, DeliveryStaff $deliveryStaff): RedirectResponse
    {
        $deliveryStaff->update($request->validated());

        // Sync Account in Chart of Accounts
        $this->accountingService->ensureAccountForStaff($deliveryStaff);

        return redirect()->route('delivery-staff.index')
            ->with('success', "Delivery staff {$deliveryStaff->name} updated.");
    }

    /**
     * Remove the specified delivery staff member from storage.
     */
    public function destroy(DeliveryStaff $deliveryStaff): RedirectResponse
    {
        if ($deliveryStaff->assignments()->exists() || $deliveryStaff->payments()->exists()) {
            return redirect()->route('delivery-staff.index')
                ->with('error', "Cannot delete {$deliveryStaff->name} as they have associated delivery assignments or payment collections. Deactivate instead.");
        }

        $name = $deliveryStaff->name;
        $deliveryStaff->delete();

        return redirect()->route('delivery-staff.index')
            ->with('success', "Delivery staff {$name} deleted.");
    }

    /**
     * Toggle active/inactive status.
     */
    public function toggleStatus(DeliveryStaff $deliveryStaff): RedirectResponse
    {
        $deliveryStaff->is_active = !$deliveryStaff->is_active;
        $deliveryStaff->save();

        $statusLabel = $deliveryStaff->is_active ? 'activated' : 'deactivated';

        return redirect()->back()
            ->with('success', "Delivery staff {$deliveryStaff->name} {$statusLabel}.");
    }
}
