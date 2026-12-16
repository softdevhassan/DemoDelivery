<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Bilty;
use App\Models\DeliveryStaff;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SearchController extends Controller
{
    /**
     * Handle universal Ctrl+K search requests across all operational models.
     */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        if (strlen($q) < 1) {
            return response()->json(['results' => []]);
        }

        $results = [];

        // 0. Navigation, Reports, System & Settings Pages
        $allNavPages = [
            [
                'title' => 'Dashboard',
                'subtitle' => 'System overview & real-time metrics',
                'url' => route('dashboard'),
                'group' => 'Navigation',
                'icon' => 'ri-dashboard-3-line',
                'permission' => null,
            ],
            [
                'title' => 'Truck Vouchers',
                'subtitle' => 'Incoming truck vouchers & cargo arrivals',
                'url' => route('truck-arrivals.index'),
                'group' => 'Navigation',
                'icon' => 'ri-inbox-archive-line',
                'permission' => 'challans',
            ],
            [
                'title' => 'New Truck Voucher',
                'subtitle' => 'Record new truck intake & voucher',
                'url' => route('truck-arrivals.create'),
                'group' => 'Actions',
                'icon' => 'ri-add-box-line',
                'permission' => 'challans',
            ],
            [
                'title' => 'Trucks',
                'subtitle' => 'Vehicle fleet, truck plates & drivers',
                'url' => route('trucks.index'),
                'group' => 'Navigation',
                'icon' => 'ri-truck-line',
                'permission' => 'trucks',
            ],
            [
                'title' => 'New Truck',
                'subtitle' => 'Register a new truck to fleet',
                'url' => route('trucks.create'),
                'group' => 'Actions',
                'icon' => 'ri-truck-line',
                'permission' => 'trucks',
            ],
            [
                'title' => 'Vendors',
                'subtitle' => 'Transporter vendors & payable accounts',
                'url' => route('vendors.index'),
                'group' => 'Navigation',
                'icon' => 'ri-truck-line',
                'permission' => 'vendors',
            ],
            [
                'title' => 'Delivery Staff',
                'subtitle' => 'Delivery boys & rider staff roster',
                'url' => route('delivery-staff.index'),
                'group' => 'Navigation',
                'icon' => 'ri-user-star-line',
                'permission' => 'delivery_staff',
            ],
            [
                'title' => 'New Delivery Staff',
                'subtitle' => 'Register a new delivery rider or driver',
                'url' => route('delivery-staff.create'),
                'group' => 'Actions',
                'icon' => 'ri-user-add-line',
                'permission' => 'delivery_staff',
            ],
            [
                'title' => 'Parties & Ledgers',
                'subtitle' => 'Consignees, customers & party accounts',
                'url' => route('parties.index'),
                'group' => 'Navigation',
                'icon' => 'ri-contacts-book-line',
                'permission' => 'parties',
            ],
            [
                'title' => 'New Party',
                'subtitle' => 'Create a new customer account',
                'url' => route('parties.create'),
                'group' => 'Actions',
                'icon' => 'ri-user-follow-line',
                'permission' => 'parties',
            ],
            [
                'title' => 'Payments & Cashier',
                'subtitle' => 'Cashier installment collections & receipts',
                'url' => route('payments.index'),
                'group' => 'Navigation',
                'icon' => 'ri-money-dollar-circle-line',
                'permission' => 'payments',
            ],
            [
                'title' => 'Bilty Register',
                'subtitle' => 'Complete bilty register & consignment logs',
                'url' => route('bilties.index'),
                'group' => 'Navigation',
                'icon' => 'ri-file-list-3-line',
                'permission' => 'bilties',
            ],
            [
                'title' => 'Users Management',
                'subtitle' => 'Manage system operators, roles & credentials',
                'url' => route('users.index'),
                'group' => 'System',
                'icon' => 'ri-shield-user-line',
                'admin_only' => true,
            ],
            [
                'title' => 'Database Backups',
                'subtitle' => 'Instant backups, SQL downloads & database restore',
                'url' => route('backups.index'),
                'group' => 'System',
                'icon' => 'ri-database-2-line',
                'permission' => 'settings_backups',
            ],
            [
                'title' => 'Settings',
                'subtitle' => 'Company logo, rates, print options & system config',
                'url' => route('settings.index'),
                'group' => 'Settings',
                'icon' => 'ri-settings-3-line',
                'permission' => 'settings_backups',
            ],
            [
                'title' => 'User Profile',
                'subtitle' => 'Account preferences & theme styling',
                'url' => route('profile'),
                'group' => 'Settings',
                'icon' => 'ri-user-settings-line',
                'permission' => null,
            ],
        ];

        $authUser = $request->user();

        $navPages = array_values(array_filter($allNavPages, function ($item) use ($authUser) {
            if (! empty($item['admin_only']) && (! $authUser || ! $authUser->isAdmin())) {
                return false;
            }
            if (! empty($item['permission']) && (! $authUser || ! $authUser->hasPermission($item['permission']))) {
                return false;
            }
            return true;
        }));

        foreach ($navPages as $page) {
            if (
                str_contains(strtolower($page['title']), strtolower($q)) ||
                str_contains(strtolower($page['subtitle']), strtolower($q)) ||
                str_contains(strtolower($page['group']), strtolower($q))
            ) {
                $results[] = [
                    'title' => $page['title'],
                    'subtitle' => $page['subtitle'],
                    'url' => $page['url'],
                    'group' => $page['group'],
                    'icon' => $page['icon'],
                ];
            }
        }

        // 1. Vendors / Transporters
        if ($authUser && $authUser->hasPermission('vendors')) {
            $vendors = \App\Models\Vendor::where('name', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%")
                ->orWhere('city', 'like', "%{$q}%")
                ->orWhere('code', 'like', "%{$q}%")
                ->take(4)
                ->get();

            foreach ($vendors as $vendor) {
                $results[] = [
                    'title' => $vendor->name,
                    'subtitle' => implode(' • ', array_filter([$vendor->city, $vendor->phone, $vendor->code])),
                    'url' => route('vendors.index', ['search' => $vendor->name]),
                    'group' => 'Vendors',
                    'icon' => 'ri-truck-line',
                ];
            }
        }

        // Trucks (truck_no, driver_name, driver_phone, transporter_name, code)
        if ($authUser && ($authUser->isAdmin() || $authUser->hasPermission('trucks') || $authUser->hasPermission('challans'))) {
            $trucks = Truck::where('truck_no', 'like', "%{$q}%")
                ->orWhere('driver_name', 'like', "%{$q}%")
                ->orWhere('driver_phone', 'like', "%{$q}%")
                ->orWhere('transporter_name', 'like', "%{$q}%")
                ->orWhere('code', 'like', "%{$q}%")
                ->take(4)
                ->get();

            foreach ($trucks as $truck) {
                $subtitleParts = array_filter([
                    $truck->driver_name,
                    $truck->driver_phone,
                    $truck->transporter_name,
                    $truck->is_active ? 'Active' : 'Inactive',
                ]);

                $results[] = [
                    'title' => $truck->truck_no,
                    'subtitle' => implode(' • ', $subtitleParts),
                    'url' => route('trucks.index', ['search' => $truck->truck_no]),
                    'group' => 'Trucks',
                    'icon' => 'ri-truck-line',
                ];
            }
        }

        // 2. Delivery Staff / Boys (specifically indexing Imran Ali, vehicle, phone, CNIC)
        if ($authUser && $authUser->hasPermission('delivery_staff')) {
            $staffMembers = DeliveryStaff::where('name', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%")
                ->orWhere('cnic', 'like', "%{$q}%")
                ->orWhere('vehicle_reg_no', 'like', "%{$q}%")
                ->orWhere('vehicle_type', 'like', "%{$q}%")
                ->orWhere('code', 'like', "%{$q}%")
                ->take(4)
                ->get();

            foreach ($staffMembers as $staff) {
                $vehicleInfo = trim(($staff->vehicle_type ?? '') . ' ' . ($staff->vehicle_reg_no ? "({$staff->vehicle_reg_no})" : ''));
                $subtitleParts = array_filter([
                    $staff->phone,
                    $vehicleInfo ?: null,
                    $staff->is_active ? 'Active' : 'Inactive',
                    $staff->code,
                ]);

                $results[] = [
                    'title' => $staff->name,
                    'subtitle' => implode(' • ', $subtitleParts),
                    'url' => route('delivery-staff.edit', $staff),
                    'group' => 'Delivery Staff',
                    'icon' => 'ri-user-star-line',
                ];
            }
        }

        // 3. Parties & Ledgers (name, phone, address, code)
        if ($authUser && $authUser->hasPermission('parties')) {
            $parties = Party::where('name', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%")
                ->orWhere('address', 'like', "%{$q}%")
                ->orWhere('code', 'like', "%{$q}%")
                ->take(4)
                ->get();

            foreach ($parties as $party) {
                $subtitleParts = array_filter([
                    $party->is_monthly_credit ? 'Monthly Credit' : 'Cash on Delivery (COD)',
                    $party->phone,
                    $party->address ? Str::limit($party->address, 25) : null,
                    $party->code,
                ]);

                $results[] = [
                    'title' => $party->name,
                    'subtitle' => implode(' • ', $subtitleParts),
                    'url' => route('parties.show', $party),
                    'group' => 'Parties & Ledgers',
                    'icon' => 'ri-contacts-book-line',
                ];
            }
        }

        // 4. Truck Inward Manifests / Arrivals (challan, origin, driver, truck, bilties)
        if ($authUser && $authUser->hasPermission('challans')) {
            $arrivals = TruckArrival::nonDraft()->where(function ($query) use ($q) {
                $query->where('challan_no', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%")
                    ->orWhere('origin_station', 'like', "%{$q}%")
                    ->orWhere('driver_name', 'like', "%{$q}%")
                    ->orWhere('driver_phone', 'like', "%{$q}%")
                    ->orWhere('arrival_date', 'like', "%{$q}%")
                    ->orWhereHas('truck', fn ($tq) => $tq->where('truck_no', 'like', "%{$q}%"))
                    ->orWhereHas('bilties', fn ($bq) => $bq->where('manual_bilty_no', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%"));

                try {
                    if (preg_match('/\d{1,4}[-\/\.]\d{1,2}/', $q)) {
                        $parsed = Carbon::parse($q)->format('Y-m-d');
                        $query->orWhere('arrival_date', 'like', "%{$parsed}%");
                    }
                } catch (\Throwable) {
                }
            })
                ->with(['truck'])
                ->take(6)
                ->get();

            foreach ($arrivals as $arrival) {
                $subtitleParts = array_filter([
                    $arrival->truck ? "Truck: {$arrival->truck->truck_no}" : null,
                    $arrival->origin_station ? "From: {$arrival->origin_station}" : null,
                    "Arrival: {$arrival->arrival_date->format('d M Y')}",
                    $arrival->driver_name ? "Driver: {$arrival->driver_name}" : null,
                    $arrival->code,
                ]);

                $results[] = [
                    'title' => "Truck Voucher #{$arrival->challan_no}",
                    'subtitle' => implode(' • ', $subtitleParts),
                    'url' => route('truck-arrivals.show', $arrival),
                    'group' => 'Truck Vouchers',
                    'icon' => 'ri-inbox-archive-line',
                ];
            }
        }

        // 5. Bilties (manual bilty no, receiver, item name, party name)
        if ($authUser && $authUser->hasPermission('bilties')) {
            $bilties = Bilty::where('manual_bilty_no', 'like', "%{$q}%")
                ->orWhere('code', 'like', "%{$q}%")
                ->orWhere('receiver_name', 'like', "%{$q}%")
                ->orWhere('receiver_phone', 'like', "%{$q}%")
                ->orWhere('item_name', 'like', "%{$q}%")
                ->orWhereHas('party', fn ($pq) => $pq->where('name', 'like', "%{$q}%"))
                ->with(['truckArrival', 'party'])
                ->take(6)
                ->get();

            foreach ($bilties as $bilty) {
                $subtitleParts = array_filter([
                    "To: {$bilty->receiver_name}",
                    $bilty->item_name,
                    $bilty->party ? "Party: {$bilty->party->name}" : null,
                    $bilty->code,
                ]);

                $arrivalCode = $bilty->truckArrival?->code ?? (string) $bilty->truck_arrival_id;

                $results[] = [
                    'title' => "Bilty #{$bilty->manual_bilty_no}",
                    'subtitle' => implode(' • ', $subtitleParts),
                    'url' => route('truck-arrivals.show', [
                        'code' => $arrivalCode,
                        'bilty_code' => $bilty->code,
                    ]),
                    'group' => 'Bilties',
                    'icon' => 'ri-file-list-3-line',
                ];
            }
        }

        // 6. Payments (code, transaction reference, related bilty #, party name)
        if ($authUser && $authUser->hasPermission('payments')) {
            $payments = Payment::with(['bilty', 'party'])
                ->where('code', 'like', "%{$q}%")
                ->orWhere('transaction_ref', 'like', "%{$q}%")
                ->orWhereHas('bilty', fn ($bq) => $bq->where('manual_bilty_no', 'like', "%{$q}%"))
                ->orWhereHas('party', fn ($pq) => $pq->where('name', 'like', "%{$q}%"))
                ->take(4)
                ->get();

            foreach ($payments as $payment) {
                $subtitleParts = array_filter([
                    $payment->party ? "Party: {$payment->party->name}" : null,
                    $payment->bilty ? "Bilty #{$payment->bilty->manual_bilty_no}" : null,
                    ucfirst($payment->payment_method) . ($payment->transaction_ref ? " ({$payment->transaction_ref})" : ''),
                    $payment->payment_date ? $payment->payment_date->format('d M Y') : null,
                ]);

                $results[] = [
                    'title' => "Payment #{$payment->code} (Rs. " . number_format((float) $payment->amount) . ")",
                    'subtitle' => implode(' • ', $subtitleParts),
                    'url' => route('payments.index', ['search' => $payment->code]),
                    'group' => 'Payments',
                    'icon' => 'ri-money-dollar-circle-line',
                ];
            }
        }

        // 7. System Users (name, username, email, role)
        if ($request->user() && $request->user()->isAdmin()) {
            $users = User::where('name', 'like', "%{$q}%")
                ->orWhere('username', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")
                ->orWhere('role', 'like', "%{$q}%")
                ->take(4)
                ->get();

            foreach ($users as $user) {
                $subtitleParts = array_filter([
                    '@' . $user->username,
                    ucfirst($user->role),
                    $user->email,
                    $user->status ? ucfirst($user->status) : null,
                ]);

                $results[] = [
                    'title' => $user->name,
                    'subtitle' => implode(' • ', $subtitleParts),
                    'url' => route('users.edit', $user),
                    'group' => 'Users',
                    'icon' => 'ri-shield-user-line',
                ];
            }
        }

        return response()->json(['results' => $results]);
    }
}
