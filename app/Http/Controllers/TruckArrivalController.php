<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\TruckArrivalDraftRequest;
use App\Http\Requests\TruckArrivalRequest;
use App\Models\Account;
use App\Models\Bilty;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryStaff;
use App\Models\JournalEntry;
use App\Models\Party;
use App\Models\PaymentMethod;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\Vendor;
use App\Models\VendorPayment;
use App\Services\AccountingService;
use App\Services\CodeGeneratorService;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TruckArrivalController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService
    ) {}

    /**
     * Display a listing of truck inward arrival manifests with filtering.
     */
    public function index(Request $request): View
    {
        $isTrash = $request->boolean('trash');

        if ($isTrash) {
            $query = TruckArrival::onlyTrashed()
                ->with([
                    'truck',
                    'bilties' => fn ($q) => $q->withTrashed(),
                    'vendor',
                    'vendorPayments' => fn ($q) => $q->withTrashed(),
                ])
                ->withCount(['bilties' => fn ($q) => $q->withTrashed()]);
        } else {
            $query = TruckArrival::with(['truck', 'bilties', 'vendor', 'vendorPayments'])
                ->withCount('bilties');
        }

        $query->voucherFilters($request->all());

        // Keep drafts editable in the list, but never count their provisional amounts.
        $posted = (clone $query)->nonDraft()->withoutEagerLoads()->select([]);
        $summary = (clone $posted)->selectRaw('COUNT(*) AS voucher_count, SUM(total_freight_amount) AS freight, SUM(CASE WHEN COALESCE(net_vendor_payable, 0) > 0 THEN net_vendor_payable ELSE total_freight_amount END) AS payable')
            ->first();
        $amounts = Bilty::when($isTrash, fn ($q) => $q->withTrashed())
            ->whereIn('truck_arrival_id', $posted->select('truck_arrivals.id'))
            ->selectRaw('SUM(freight_amount) AS freight, SUM(other_charges) AS service, SUM(labour_amount) AS labour, SUM(net_amount) AS net')->first();
        $totalInwardFreightSum = (float) $summary->freight;
        $totalVendorPayableSum = (float) ($summary->payable ?? $totalInwardFreightSum);
        $totalTransportFreightSum = (float) ($amounts->freight ?? 0);
        $totalServiceSum = (float) ($amounts->service ?? 0);
        $totalLabourSum = (float) ($amounts->labour ?? 0);
        $totalNetSum = (float) ($amounts->net ?? $totalInwardFreightSum);

        $postedIds = (clone $posted)->select('truck_arrivals.id');
        $spotPaidSum = (float) (clone $posted)->sum('driver_paid_amount');
        $laterPaidSum = (float) \App\Models\VendorPayment::whereIn('truck_arrival_id', $postedIds)->sum('amount');
        $totalVendorPaidSum = round($spotPaidSum + $laterPaidSum, 2);

        $manifests = $query
            ->orderByDesc('arrival_date')
            ->orderByDesc('id')
            ->paginate((int) $request->input('per_page', 100))
            ->withQueryString();

        $vendors = Vendor::where('is_active', true)->orderBy('name')->get();
        $trucks = Truck::where('is_active', true)->orderBy('truck_no')->get();
        $trashCount = TruckArrival::onlyTrashed()->count();

        return view('truck-arrivals.index', [
            'manifests' => $manifests,
            'vendors' => $vendors,
            'trucks' => $trucks,
            'postedVoucherCount' => (int) $summary->voucher_count,
            'totalInwardFreightSum' => $totalInwardFreightSum,
            'totalVendorPayableSum' => $totalVendorPayableSum,
            'totalTransportFreightSum' => $totalTransportFreightSum,
            'totalServiceSum' => $totalServiceSum,
            'totalLabourSum' => $totalLabourSum,
            'totalNetSum' => $totalNetSum,
            'totalVendorPaidSum' => $totalVendorPaidSum,
            'isTrash' => $isTrash,
            'trashCount' => $trashCount,
            'filters' => $request->only(['search', 'vendor_id', 'status', 'from_date', 'to_date', 'date_from', 'date_to', 'trash']),
        ]);
    }

    /**
     * Show the form for creating a new truck inward arrival.
     */
    public function create(): View
    {
        $vendors = Vendor::where('is_active', true)->orderBy('name')->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->with('account')->orderBy('name')->get();
        $trucks = Truck::where('is_active', true)->orderBy('truck_no')->get();
        $parties = Party::where('is_active', true)->orderBy('name')->get();
        $deliveryStaff = DeliveryStaff::where('is_active', true)->orderBy('name')->get();

        return view('truck-arrivals.create', [
            'vendors' => $vendors,
            'paymentMethods' => $paymentMethods,
            'trucks' => $trucks,
            'parties' => $parties,
            'deliveryStaff' => $deliveryStaff,
            'draft' => null,
            'defaultOrigin' => '',
            'defaultDate' => Carbon::now()->toDateString(),
            'defaultLabourCost' => (float) SettingService::get('default_labour_cost', '150.00'),
            'defaultLocalDeliveryCost' => (float) SettingService::get('default_local_delivery_cost', '50.00'),
        ]);
    }

    /**
     * Resume editing an unfinished draft manifest.
     */
    public function resumeDraft(string $code): View
    {
        $draft = TruckArrival::with(['bilties', 'truck', 'vendor', 'paymentMethod'])
            ->where('code', $code)
            ->firstOrFail();

        if ($draft->status !== 'draft') {
            abort(403, 'Cannot edit a finalized truck arrival manifest.');
        }

        $vendors = Vendor::where('is_active', true)->orderBy('name')->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->with('account')->orderBy('name')->get();
        $trucks = Truck::where('is_active', true)->orderBy('truck_no')->get();
        $parties = Party::where('is_active', true)->orderBy('name')->get();
        $deliveryStaff = DeliveryStaff::where('is_active', true)->orderBy('name')->get();

        return view('truck-arrivals.create', [
            'vendors' => $vendors,
            'paymentMethods' => $paymentMethods,
            'trucks' => $trucks,
            'parties' => $parties,
            'deliveryStaff' => $deliveryStaff,
            'draft' => $draft,
            'defaultOrigin' => $draft->origin_station ?? 'Lahore',
            'defaultDate' => $draft->arrival_date ? $draft->arrival_date->format('Y-m-d') : Carbon::now()->toDateString(),
            'defaultLabourCost' => (float) SettingService::get('default_labour_cost', '150.00'),
            'defaultLocalDeliveryCost' => (float) SettingService::get('default_local_delivery_cost', '50.00'),
        ]);
    }

    /**
     * Finalize manifest transaction and store all bilty records.
     */
    public function store(TruckArrivalRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        $arrival = DB::transaction(function () use ($validated, $request): TruckArrival {
            /** @var TruckArrival|null $arrival */
            $arrival = null;

            if ($request->filled('code')) {
                $arrival = TruckArrival::where('code', $request->code)->lockForUpdate()->first();
                // A delayed autosave must not turn a posted voucher back into a draft.
                abort_if($arrival && $arrival->status !== 'draft', 403, 'Cannot modify a finalized truck arrival manifest.');
            }

            if (!$arrival) {
                $arrival = new TruckArrival();
            }

            $arrival->vendor_id = !empty($validated['vendor_id']) ? (int) $validated['vendor_id'] : null;
            $rawCommType = $validated['commission_type'] ?? $validated['case_type'] ?? 'vendor_truck';
            $isOwnTruck = in_array($rawCommType, ['own_truck', 'add'], true) || ((float)($validated['goods_rent'] ?? 0) > 0);
            $caseType = $isOwnTruck ? 'own_truck' : 'vendor_truck';
            $arrival->commission_type = $caseType;
            if (\Illuminate\Support\Facades\Schema::hasColumn('truck_arrivals', 'case_type')) {
                $arrival->case_type = $caseType;
            }
            $arrival->commission_rate = (float) ($validated['commission_rate'] ?? 0.00);
            $arrival->goods_rent = (float) ($validated['goods_rent'] ?? 0.00);
            $arrival->paid_bilties_total = (float) ($validated['paid_bilties_total'] ?? 0.00);
            $arrival->truck_id = !empty($validated['truck_id']) ? (int) $validated['truck_id'] : null;
            $arrival->truck_no = $validated['truck_no'] ?? null;
            if (!$arrival->truck_no && $arrival->truck_id) {
                $arrival->truck_no = Truck::where('id', $arrival->truck_id)->value('truck_no');
            }
            $arrival->arrival_date = Carbon::parse($validated['arrival_date']);
            $arrival->origin_station = $validated['origin_station'];
            $arrival->driver_name = $validated['driver_name'] ?? null;
            $arrival->driver_phone = $validated['driver_phone'] ?? null;
            $arrival->challan_no = $validated['challan_no'];
            $arrival->declared_bilty_count = (int) $validated['declared_bilty_count'];
            $arrival->declared_voucher_amount = (float) ($validated['declared_voucher_amount'] ?? 0);
            $arrival->driver_paid_amount = (float) ($validated['driver_paid_amount'] ?? 0);
            $arrival->payment_method_id = !empty($validated['payment_method_id']) ? (int) $validated['payment_method_id'] : null;
            $arrival->status = 'finalized';
            $arrival->notes = $request->input('notes');
            $arrival->save();

            // Clear previous draft bilties permanently if updating a draft so Trash stays clean
            $arrival->bilties()->withTrashed()->forceDelete();

            $biltiesData = $validated['bilties'];
            $originFreightSum = 0.0;
            $labourSum = 0.0;
            $serviceChargesSum = 0.0;
            $totalFreight = 0.0;
            $computedPaidBilties = 0.0;
            $codeGenerator = app(CodeGeneratorService::class);

            foreach ($biltiesData as $row) {
                $booked = (isset($row['booked_packages']) && $row['booked_packages'] !== '') ? (int) $row['booked_packages'] : 1;
                $received = (isset($row['received_packages']) && $row['received_packages'] !== '') ? (int) $row['received_packages'] : 0;
                $shortage = max(0, $booked - $received);

                $freight = (float) ($row['freight_amount'] ?? 0);
                $labour = (float) ($row['labour_amount'] ?? 0);
                $other = (float) ($row['other_charges'] ?? 0);
                $isPP = ($isOwnTruck) && (!empty($row['is_pp']) || (isset($row['payment_type']) && $row['payment_type'] === 'paid'));

                $originFreightSum += $freight;
                $labourSum += $labour;
                $serviceChargesSum += $other;

                $partyId = !empty($row['party_id']) ? (int) $row['party_id'] : null;
                $selectedParty = $partyId ? Party::find($partyId) : null;

                if ($isPP) {
                    $computedPaidBilties += $freight;
                    $paymentType = ($selectedParty && $selectedParty->is_monthly_credit)
                        ? 'monthly_credit'
                        : ((isset($row['payment_type']) && $row['payment_type'] === 'monthly_credit') ? 'monthly_credit' : 'to_pay');
                    // Consignee only owes local labour and service charges at destination counter
                    $net = $labour + $other;
                    $paidAmount = 0.0;
                    $balanceAmount = $net;
                    $paymentStatus = ($net > 0) ? 'unpaid' : 'paid';
                } else {
                    if ($selectedParty && $selectedParty->is_monthly_credit) {
                        $paymentType = 'monthly_credit';
                    } else {
                        $paymentType = $row['payment_type'] ?? 'to_pay'; // to_pay, paid, monthly_credit
                    }
                    $net = $freight + $labour + $other;
                    $paidAmount = ($paymentType === 'paid') ? $net : 0.0;
                    $balanceAmount = ($paymentType === 'paid') ? 0.0 : $net;
                    $paymentStatus = ($paymentType === 'paid') ? 'paid' : 'unpaid';
                }

                $totalFreight += $net;

                // Generate sequence code
                $biltyCode = $codeGenerator->generate('BL', 'bilties', 'code', $arrival->arrival_date);

                if ($selectedParty && $paymentType === 'monthly_credit') {
                    if (!$selectedParty->is_monthly_credit) {
                        $selectedParty->updateQuietly(['is_monthly_credit' => true]);
                    }
                }

                $deliveryStaffId = !empty($row['delivery_staff_id']) ? (int) $row['delivery_staff_id'] : null;
                $deliveryStatus = $deliveryStaffId ? 'assigned' : 'in_warehouse';

                $bilty = $arrival->bilties()->create([
                    'code' => $biltyCode,
                    'party_id' => !empty($row['party_id']) ? (int) $row['party_id'] : null,
                    'delivery_staff_id' => $deliveryStaffId,
                    'manual_bilty_no' => $row['manual_bilty_no'],
                    'receiver_name' => !empty($row['receiver_name']) ? $row['receiver_name'] : 'Walk-in Customer',
                    'receiver_phone' => $row['receiver_phone'] ?? null,
                    'receiver_address' => $row['receiver_address'] ?? null,
                    'sender_name' => $row['sender_name'] ?? ($arrival->vendor?->name ?? 'Lahore Hub'),
                    'item_name' => !empty($row['item_name']) ? $row['item_name'] : 'General Goods',
                    'weight' => $row['weight'] ?? null,
                    'booked_packages' => $booked,
                    'received_packages' => $received,
                    'shortage_packages' => $shortage,
                    'freight_amount' => $freight,
                    'labour_amount' => $labour,
                    'other_charges' => $other,
                    'net_amount' => $net,
                    'paid_amount' => $paidAmount,
                    'balance_amount' => $balanceAmount,
                    'payment_type' => $paymentType,
                    'is_pp' => $isPP,
                    'delivery_status' => $deliveryStatus,
                    'payment_status' => $paymentStatus,
                ]);

                if ($deliveryStaffId) {
                    $assignment = \App\Models\DeliveryAssignment::create([
                        'bilty_id' => $bilty->id,
                        'status' => 'assigned',
                        'dispatched_at' => Carbon::now(),
                    ]);
                    $assignment->staff()->attach($deliveryStaffId);
                }

                if ($paymentType === 'paid' && $paidAmount > 0) {
                    $payment = \App\Models\Payment::create([
                        'code' => $codeGenerator->generate('PY', 'payments', 'code', $arrival->arrival_date),
                        'bilty_id' => $bilty->id,
                        'party_id' => $bilty->party_id,
                        'delivery_staff_id' => $bilty->delivery_staff_id,
                        'received_by_user_id' => \Illuminate\Support\Facades\Auth::id() ?? 1,
                        'amount' => $paidAmount,
                        'payment_date' => $arrival->arrival_date,
                        'payment_method' => 'cash',
                        'notes' => "Cash collected at intake for Bilty #{$bilty->manual_bilty_no}",
                    ]);
                    if (\Illuminate\Support\Facades\Schema::hasTable('bilty_payment')) {
                        $payment->bilties()->syncWithoutDetaching([$bilty->id => ['allocated_amount' => $paidAmount]]);
                    }
                    $this->accountingService->recordCustomerPayment($payment, (int) (\Illuminate\Support\Facades\Auth::id() ?? 1));
                }
            }

            $commissionRate = (float) $arrival->commission_rate;

            $voucherTotal = (float)($validated['total_freight'] ?? 0) > 0
                ? (float) $validated['total_freight']
                : $originFreightSum;

            if ($isOwnTruck) {
                // CASE 1: Company Own Fleet / Hired Truck Sent to Lahore (Image 2)
                // Subtotal = Total Voucher - Rent of Goods - Paid Bilties
                $paidBilties = ((float)($validated['paid_bilties_total'] ?? 0) > 0)
                    ? (float) $validated['paid_bilties_total']
                    : $computedPaidBilties;
                $arrival->paid_bilties_total = $paidBilties;
                $arrival->goods_rent = (float) ($validated['goods_rent'] ?? 0.00);

                $subtotal = round($voucherTotal - (float) $arrival->goods_rent - $paidBilties, 2);
                $arrival->subtotal_balance = $subtotal;

                $commissionAmount = (float) ($validated['commission_amount'] ?? 0);
                if ($commissionAmount == 0 && $commissionRate > 0) {
                    $commissionAmount = round(((float) $arrival->goods_rent * $commissionRate) / 100, 2);
                }
                $arrival->commission_amount = $commissionAmount;
                $arrival->commission_type = 'own_truck';

                $grossPayable = round($subtotal + $commissionAmount, 2);
                $driverPaid = max(0.0, (float) ($validated['driver_paid_amount'] ?? 0.0));
                $netVendorPayable = max(0.0, round($grossPayable - $driverPaid, 2));
            } else {
                // CASE 2: Vendor Truck Coming to Gujranwala Hub (Image 2)
                $commissionAmount = (float) ($validated['commission_amount'] ?? 0);
                if ($commissionAmount == 0 && $commissionRate > 0) {
                    $commissionAmount = round(($voucherTotal * $commissionRate) / 100, 2);
                }
                $arrival->commission_amount = $commissionAmount;
                $arrival->commission_type = 'vendor_truck';
                $arrival->subtotal_balance = round($voucherTotal - $commissionAmount, 2);

                $grossPayable = round($voucherTotal - $commissionAmount, 2);
                $driverPaid = max(0.0, (float) ($validated['driver_paid_amount'] ?? 0.0));
                $netVendorPayable = max(0.0, round($grossPayable - $driverPaid, 2));
            }

            $arrival->driver_paid_amount = $driverPaid;
            $arrival->net_vendor_payable = $netVendorPayable;
            $arrival->status = 'finalized';
            $arrival->actual_bilty_count = count($biltiesData);
            $arrival->origin_total = $voucherTotal;
            $arrival->local_addition_total = $labourSum + $serviceChargesSum;
            $arrival->declared_voucher_amount = $voucherTotal;
            $arrival->total_freight_amount = $totalFreight > 0 ? $totalFreight : ($voucherTotal + $labourSum + $serviceChargesSum);
            $arrival->save();

            // Double-entry accounting for Vendor, Labour & Spot Driver Payment (Idempotent: only post if not already posted)
            if ($arrival->journal_entry_id === null) {
                $paymentMethod = $arrival->payment_method_id ? PaymentMethod::with('account')->find($arrival->payment_method_id) : null;
                $cashOrBankAcc = $paymentMethod?->account ?? Account::where('code', '1010')->first();
                $labourPayableAccount = Account::where('code', '2030')->first();

                if ($arrival->vendor_id) {
                    $vendor = Vendor::find($arrival->vendor_id);
                    if ($vendor) {
                        $vendorAccount = $this->accountingService->ensureAccountForVendor($vendor);
                        $freightExpenseAccount = Account::where('code', '5010')->first()
                            ?? Account::where('type', 'expense')->first();
                        $commissionIncomeAccount = Account::where('code', '4040')->first()
                            ?? Account::where('type', 'revenue')->first();

                        if ($freightExpenseAccount && $vendorAccount && ($voucherTotal > 0 || $grossPayable > 0 || $netVendorPayable > 0)) {
                            $lines = [];

                            // Debit Freight Expense Account (5010): gross transport expense of the voucher
                            $fullExpense = $isOwnTruck ? $grossPayable : round($grossPayable + $commissionAmount, 2);
                            if ($fullExpense > 0) {
                                $lines[] = [
                                    'account_id' => $freightExpenseAccount->id,
                                    'debit' => $fullExpense,
                                    'credit' => 0.0,
                                    'notes' => $isOwnTruck
                                        ? "Own fleet net voucher expense for challan {$arrival->challan_no}"
                                        : "Origin freight expense for voucher {$arrival->challan_no}",
                                ];
                            }

                            // In Case 2, Credit Commission Income Account (4040) if commission is retained
                            if (! $isOwnTruck && $commissionAmount > 0 && $commissionIncomeAccount) {
                                $lines[] = [
                                    'account_id' => $commissionIncomeAccount->id,
                                    'debit' => 0.0,
                                    'credit' => $commissionAmount,
                                    'notes' => "Delivery {$commissionRate}% commission retained for voucher {$arrival->challan_no}",
                                ];
                            }

                            // Credit Gate Cash Account if spot cash paid to driver at gate
                            if ($driverPaid > 0 && $cashOrBankAcc) {
                                $lines[] = [
                                    'account_id' => $cashOrBankAcc->id,
                                    'debit' => 0.0,
                                    'credit' => $driverPaid,
                                    'notes' => 'Driver spot cash paid at gate for voucher ' . $arrival->challan_no,
                                ];
                            }

                            // Credit Vendor Account for net remaining payable
                            $vendorPayableCredit = max(0.0, round($grossPayable - $driverPaid, 2));
                            if ($vendorPayableCredit > 0) {
                                $lines[] = [
                                    'account_id' => $vendorAccount->id,
                                    'debit' => 0.0,
                                    'credit' => $vendorPayableCredit,
                                    'notes' => 'Net remaining payable to vendor ' . $vendor->name,
                                ];
                            }

                            // Accrued Labour Charges Liability (Account 2030)
                            if ($labourSum > 0 && $labourPayableAccount) {
                                $labourExpenseAccount = Account::where('code', '5040')->first() ?? $freightExpenseAccount;
                                $lines[] = [
                                    'account_id' => $labourExpenseAccount->id,
                                    'debit' => $labourSum,
                                    'credit' => 0.0,
                                    'notes' => "Accrued labour handling expense for voucher {$arrival->challan_no}",
                                ];
                                $lines[] = [
                                    'account_id' => $labourPayableAccount->id,
                                    'debit' => 0.0,
                                    'credit' => $labourSum,
                                    'notes' => "Accrued labour liability payable for voucher {$arrival->challan_no}",
                                ];
                            }

                            if (! empty($lines)) {
                                $journalEntry = $this->accountingService->recordEntry(
                                    $arrival->arrival_date,
                                    "Inward Voucher {$arrival->challan_no} from {$vendor->name}" . ($arrival->truck_no ? " (Truck: {$arrival->truck_no})" : ''),
                                    $lines,
                                    'truck_arrival',
                                    $arrival->id,
                                    $arrival->code,
                                    Auth::id()
                                );

                                $arrival->journal_entry_id = $journalEntry->id;
                                $arrival->save();

                                // If vendor truck and driver paid spot cash at gate, record VendorPayment for vendor payouts list
                                if ($driverPaid > 0) {
                                    $vpCode = $codeGenerator->generate('VP', 'vendor_payments', 'code', $arrival->arrival_date);
                                    \App\Models\VendorPayment::create([
                                        'code' => $vpCode,
                                        'vendor_id' => $vendor->id,
                                        'truck_arrival_id' => $arrival->id,
                                        'payment_account_id' => $cashOrBankAcc->id,
                                        'amount' => $driverPaid,
                                        'payment_date' => $arrival->arrival_date,
                                        'payment_method' => 'Cash',
                                        'reference_no' => 'Spot Cash @ Gate',
                                        'notes' => "Spot driver payment disbursed at arrival gate for voucher #{$arrival->challan_no}",
                                        'journal_entry_id' => $journalEntry->id,
                                        'created_by_user_id' => Auth::id() ?? 1,
                                    ]);
                                }

                                // Update vendor balance with net remaining payable
                                $vendor->recalculateBalance();
                            }
                        }
                    }
                } elseif ($arrival->case_type === 'own_truck') {
                    // If own fleet truck without vendor and driver paid on spot
                    if ($driverPaid > 0 && $cashOrBankAcc) {
                        $driverExpAccount = Account::where('code', '5020')->first() ?? Account::where('type', 'expense')->first();
                        if ($driverExpAccount) {
                            $lines = [
                                [
                                    'account_id' => $driverExpAccount->id,
                                    'debit' => $driverPaid,
                                    'credit' => 0.0,
                                    'notes' => "Driver en-route fuel/expense for own truck {$arrival->truck_no}",
                                ],
                                [
                                    'account_id' => $cashOrBankAcc->id,
                                    'debit' => 0.0,
                                    'credit' => $driverPaid,
                                    'notes' => "Paid to driver {$arrival->driver_name}",
                                ],
                            ];
                            $journalEntry = $this->accountingService->recordEntry(
                                $arrival->arrival_date,
                                "Own Fleet Inward Trip {$arrival->challan_no} (Truck: {$arrival->truck_no})",
                                $lines,
                                'truck_arrival',
                                $arrival->id,
                                $arrival->code,
                                Auth::id()
                            );
                            $arrival->journal_entry_id = $journalEntry->id;
                            $arrival->save();
                        }
                    }
                }
            }

            if ($arrival->vendor_id) {
                Vendor::find($arrival->vendor_id)?->recalculateBalance();
            }

            return $arrival;
        });

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => "Truck Inward Manifest {$arrival->code} finalized with {$arrival->actual_bilty_count} bilties.",
                'redirect_url' => route('truck-arrivals.show', $arrival->code),
            ]);
        }

        return redirect()->route('truck-arrivals.show', $arrival->code)
            ->with('success', "Truck Inward Manifest {$arrival->code} finalized with {$arrival->actual_bilty_count} bilties.");
    }

    /**
     * AJAX autosave endpoint for saving draft manifest state debounced.
     */
    public function autosave(TruckArrivalDraftRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $arrival = DB::transaction(function () use ($validated, $request): TruckArrival {
            /** @var TruckArrival|null $arrival */
            $arrival = null;

            if ($request->filled('code')) {
                $arrival = TruckArrival::where('code', $request->code)->lockForUpdate()->first();
                // A delayed autosave must not turn a posted voucher back into a draft.
                abort_if($arrival && $arrival->status !== 'draft', 403, 'Cannot modify a finalized truck arrival manifest.');
            }

            if (!$arrival) {
                $arrival = new TruckArrival();
            }

            // Fallback truck if not chosen yet to satisfy foreign key
            $truckId = !empty($validated['truck_id'])
                ? (int) $validated['truck_id']
                : ($arrival->truck_id ?? Truck::where('is_active', true)->value('id') ?? Truck::value('id'));

            if (!$truckId) {
                $truckId = Truck::create([
                    'truck_no' => !empty($validated['truck_no']) ? $validated['truck_no'] : 'DRAFT-TRUCK',
                    'is_active' => true,
                ])->id;
            }

            $arrival->vendor_id = !empty($validated['vendor_id']) ? (int) $validated['vendor_id'] : $arrival->vendor_id;
            $rawCommType = $validated['commission_type'] ?? $validated['case_type'] ?? $arrival->commission_type ?? $arrival->case_type ?? 'vendor_truck';
            $isOwnTruck = in_array($rawCommType, ['own_truck', 'add'], true) || ((float)($validated['goods_rent'] ?? $arrival->goods_rent ?? 0) > 0);
            $caseType = $isOwnTruck ? 'own_truck' : 'vendor_truck';
            $arrival->commission_type = $caseType;
            if (\Illuminate\Support\Facades\Schema::hasColumn('truck_arrivals', 'case_type')) {
                $arrival->case_type = $caseType;
            }
            $arrival->commission_rate = (float) ($validated['commission_rate'] ?? ($arrival->commission_rate ?? 0.00));
            $arrival->goods_rent = (float) ($validated['goods_rent'] ?? ($arrival->goods_rent ?? 0.00));
            $arrival->truck_id = $truckId;
            $arrival->truck_no = $validated['truck_no'] ?? ($arrival->truck_no ?? Truck::where('id', $truckId)->value('truck_no'));
            $arrival->driver_paid_amount = (float) ($validated['driver_paid_amount'] ?? ($arrival->driver_paid_amount ?? 0));
            $arrival->payment_method_id = !empty($validated['payment_method_id']) ? (int) $validated['payment_method_id'] : $arrival->payment_method_id;
            $arrival->arrival_date = !empty($validated['arrival_date'])
                ? Carbon::parse($validated['arrival_date'])
                : ($arrival->arrival_date ?? Carbon::now());
            $arrival->origin_station = $validated['origin_station'] ?? ($arrival->origin_station ?? 'Lahore');
            $arrival->driver_name = $validated['driver_name'] ?? $arrival->driver_name;
            $arrival->driver_phone = $validated['driver_phone'] ?? $arrival->driver_phone;
            $arrival->challan_no = $validated['challan_no'] ?? $arrival->challan_no;
            $arrival->declared_bilty_count = (int) ($validated['declared_bilty_count'] ?? $arrival->declared_bilty_count ?? 0);
            $arrival->declared_voucher_amount = (float) ($validated['declared_voucher_amount'] ?? ($arrival->declared_voucher_amount ?? 0));
            $arrival->status = 'draft';
            $arrival->notes = $request->input('notes', $arrival->notes);
            $arrival->save();

            // Sync draft bilties without polluting trash
            $arrival->bilties()->withTrashed()->forceDelete();

            $biltiesData = $request->input('bilties', []);
            $codeGenerator = app(CodeGeneratorService::class);
            $originFreightSum = 0.0;
            $labourSum = 0.0;
            $serviceChargesSum = 0.0;
            $totalFreight = 0.0;
            $computedPaidBilties = 0.0;
            $actualCount = 0;

            if (is_array($biltiesData)) {
                foreach ($biltiesData as $row) {
                    if (!is_array($row)) {
                        continue;
                    }

                    // Skip rows that are completely empty
                    $hasContent = !empty($row['manual_bilty_no'])
                        || !empty($row['receiver_name'])
                        || !empty($row['item_name'])
                        || !empty($row['freight_amount']);

                    if (!$hasContent) {
                        continue;
                    }

                    $booked = (int) ($row['booked_packages'] ?? 0);
                    $received = (int) ($row['received_packages'] ?? 0);
                    $shortage = max(0, $booked - $received);

                    $freight = (float) ($row['freight_amount'] ?? 0);
                    $labour = (float) ($row['labour_amount'] ?? 0);
                    $other = (float) ($row['other_charges'] ?? 0);
                    $isPP = ($isOwnTruck) && (!empty($row['is_pp']) || (isset($row['payment_type']) && $row['payment_type'] === 'paid'));

                    $originFreightSum += $freight;
                    $labourSum += $labour;
                    $serviceChargesSum += $other;

                    if ($isPP) {
                        $computedPaidBilties += $freight;
                        $paymentType = (!empty($row['party_id']) && isset($row['payment_type']) && $row['payment_type'] === 'monthly_credit')
                            ? 'monthly_credit'
                            : 'to_pay';
                        $net = $labour + $other;
                        $paidAmount = 0.0;
                        $balanceAmount = $net;
                        $paymentStatus = ($net > 0) ? 'unpaid' : 'paid';
                    } else {
                        $paymentType = in_array($row['payment_type'] ?? '', ['to_pay', 'paid', 'monthly_credit'], true)
                            ? $row['payment_type']
                            : 'to_pay';
                        $net = $freight + $labour + $other;
                        $paidAmount = ($paymentType === 'paid') ? $net : 0.0;
                        $balanceAmount = ($paymentType === 'paid') ? 0.0 : $net;
                        $paymentStatus = ($paymentType === 'paid') ? 'paid' : 'unpaid';
                    }
                    $totalFreight += $net;

                    $biltyCode = $codeGenerator->generate('BL', 'bilties', 'code', $arrival->arrival_date);

                    $arrival->bilties()->create([
                        'code' => $biltyCode,
                        'party_id' => !empty($row['party_id']) ? (int) $row['party_id'] : null,
                        'manual_bilty_no' => $row['manual_bilty_no'] ?? '',
                        'receiver_name' => $row['receiver_name'] ?? 'TBD',
                        'receiver_phone' => $row['receiver_phone'] ?? null,
                        'receiver_address' => $row['receiver_address'] ?? null,
                        'sender_name' => $row['sender_name'] ?? ($arrival->vendor?->name ?? 'Lahore Hub'),
                        'item_name' => $row['item_name'] ?? 'General Cargo',
                        'weight' => $row['weight'] ?? null,
                        'booked_packages' => $booked,
                        'received_packages' => $received,
                        'shortage_packages' => $shortage,
                        'freight_amount' => $freight,
                        'labour_amount' => $labour,
                        'other_charges' => $other,
                        'net_amount' => $net,
                        'paid_amount' => $paidAmount,
                        'balance_amount' => $balanceAmount,
                        'payment_type' => $paymentType,
                        'is_pp' => $isPP,
                        'delivery_status' => 'in_warehouse',
                        'payment_status' => $paymentStatus,
                    ]);

                    $actualCount++;
                }
            }

            $commissionRate = (float) $arrival->commission_rate;
            $voucherTotal = (float) ($validated['total_freight'] ?? ($validated['declared_voucher_amount'] ?? 0)) > 0
                ? (float) ($validated['total_freight'] ?? $validated['declared_voucher_amount'])
                : $originFreightSum;

            if ($isOwnTruck) {
                // CASE 1: Company Own Fleet / Hired Truck Sent to Lahore
                $paidBilties = ((float) ($validated['paid_bilties_total'] ?? 0) > 0)
                    ? (float) $validated['paid_bilties_total']
                    : $computedPaidBilties;
                $arrival->paid_bilties_total = $paidBilties;
                $arrival->goods_rent = (float) ($validated['goods_rent'] ?? ($arrival->goods_rent ?? 0.00));

                $subtotal = round($voucherTotal - (float) $arrival->goods_rent - $paidBilties, 2);
                $arrival->subtotal_balance = $subtotal;

                $commissionAmount = (float) ($validated['commission_amount'] ?? 0);
                if ($commissionAmount == 0 && $commissionRate > 0) {
                    $commissionAmount = round(((float) $arrival->goods_rent * $commissionRate) / 100, 2);
                }
                $arrival->commission_amount = $commissionAmount;
                $arrival->commission_type = 'own_truck';

                $grossPayable = round($subtotal + $commissionAmount, 2);
                $driverPaid = max(0.0, (float) ($validated['driver_paid_amount'] ?? ($arrival->driver_paid_amount ?? 0.0)));
                $netVendorPayable = max(0.0, round($grossPayable - $driverPaid, 2));
            } else {
                // CASE 2: Vendor Truck Coming to Gujranwala Hub
                $commissionAmount = (float) ($validated['commission_amount'] ?? 0);
                if ($commissionAmount == 0 && $commissionRate > 0) {
                    $commissionAmount = round(($voucherTotal * $commissionRate) / 100, 2);
                }
                $arrival->commission_amount = $commissionAmount;
                $arrival->commission_type = 'vendor_truck';
                $arrival->subtotal_balance = round($voucherTotal - $commissionAmount, 2);

                $grossPayable = round($voucherTotal - $commissionAmount, 2);
                $driverPaid = max(0.0, (float) ($validated['driver_paid_amount'] ?? ($arrival->driver_paid_amount ?? 0.0)));
                $netVendorPayable = $grossPayable;
            }

            $arrival->driver_paid_amount = $driverPaid;
            $arrival->net_vendor_payable = $netVendorPayable;
            $arrival->status = 'draft';
            $arrival->actual_bilty_count = $actualCount;
            $arrival->origin_total = $voucherTotal;
            $arrival->local_addition_total = $labourSum + $serviceChargesSum;
            $arrival->declared_voucher_amount = $voucherTotal;
            $arrival->total_freight_amount = $totalFreight > 0 ? $totalFreight : ($voucherTotal + $labourSum + $serviceChargesSum);
            $arrival->save();

            return $arrival;
        });

        return response()->json([
            'status' => true,
            'message' => 'Draft saved successfully',
            'data' => [
                'code' => $arrival->code,
                'saved_at' => Carbon::now()->format('h:i:s A'),
                'actual_bilty_count' => $arrival->actual_bilty_count,
                'total_freight_amount' => $arrival->total_freight_amount,
                'driver_paid_amount' => $arrival->driver_paid_amount,
                'net_vendor_payable' => $arrival->net_vendor_payable,
            ],
        ]);
    }

    /**
     * Display the specified manifest operations view.
     */
    public function show(string $code): View
    {
        $manifest = TruckArrival::nonDraft()->with([
            'vendor',
            'truck',
            'paymentMethod',
            'journalEntry',
            'bilties.party',
            'bilties.payments.deliveryStaff',
            'bilties.payments.receivedByUser',
            'bilties.deliveryAssignments.staff',
            'bilties.siblingBilties.truckArrival.truck',
        ])
            ->where('code', $code)
            ->firstOrFail();

        $vendorPayoutsTotal = (float) VendorPayment::where('truck_arrival_id', $manifest->id)->sum('amount');
        if ($vendorPayoutsTotal == 0.0 && $manifest->vendor_id) {
            $vendorPayouts = VendorPayment::where('truck_arrival_id', $manifest->id)
                ->orWhere(function ($q) use ($manifest): void {
                    if ($manifest->vendor_id) {
                        $q->where('vendor_id', $manifest->vendor_id)
                            ->whereDate('payment_date', '>=', $manifest->arrival_date);
                    }
                })->get();
            $vendorPayoutsTotal = (float) $vendorPayouts->sum('amount');
        } else {
            $vendorPayouts = VendorPayment::where('truck_arrival_id', $manifest->id)->get();
        }

        $deliveryStaff = DeliveryStaff::where('is_active', true)->orderBy('name')->get();

        return view('truck-arrivals.show', [
            'manifest' => $manifest,
            'deliveryStaff' => $deliveryStaff,
            'vendorPayouts' => $vendorPayouts,
            'vendorPayoutsTotal' => $vendorPayoutsTotal,
        ]);
    }

    /**
     * Show form to edit an existing Challan / Manifest (Admin only).
     */
    public function edit(string $code): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Unauthorized. Only administrators can edit Vouchers / Inward Manifests.');
        }

        $manifest = TruckArrival::nonDraft()->with(['vendor', 'bilties'])
            ->where('code', $code)
            ->firstOrFail();

        $vendors = Vendor::where('is_active', true)
            ->orWhere('id', $manifest->vendor_id)
            ->orderBy('name')
            ->get();

        return view('truck-arrivals.edit', [
            'manifest' => $manifest,
            'vendors' => $vendors,
        ]);
    }

    /**
     * Update an existing Voucher / Manifest (Admin only).
     */
    public function update(Request $request, string $code): RedirectResponse
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Unauthorized. Only administrators can edit Vouchers / Inward Manifests.');
        }

        $manifest = TruckArrival::nonDraft()->where('code', $code)->firstOrFail();

        $validated = $request->validate([
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'truck_no' => ['nullable', 'string', 'max:50'],
            'arrival_date' => ['required', 'date'],
            'origin_station' => ['required', 'string', 'max:100'],
            'challan_no' => ['nullable', 'string', 'max:50'],
            'voucher_no' => ['nullable', 'string', 'max:50'],
            'driver_name' => ['nullable', 'string', 'max:100'],
            'driver_phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (empty($validated['challan_no']) && ! empty($validated['voucher_no'])) {
            $validated['challan_no'] = $validated['voucher_no'];
        }

        $manifest->update($validated);

        return redirect()->route('truck-arrivals.show', $manifest->code)
            ->with('success', "Voucher {$manifest->code} updated successfully.");
    }

    /**
     * Soft-delete a draft or finalized manifest along with related records and accounting entries.
     */
    public function destroy(string $code): RedirectResponse
    {
        $manifest = TruckArrival::with(['bilties.payments', 'bilties.deliveryAssignments', 'vendorPayments', 'vendor'])
            ->where('code', $code)
            ->firstOrFail();

        DB::transaction(function () use ($manifest): void {
            $partyIds = $manifest->bilties->pluck('party_id')->filter()->unique()->values();

            foreach ($manifest->bilties as $bilty) {
                foreach ($bilty->payments as $payment) {
                    if ($payment->bilties()->count() <= 1) {
                        $paymentEntry = JournalEntry::where('reference_type', 'payment')
                            ->where('reference_id', $payment->id)
                            ->first();
                        $this->accountingService->softDeleteJournalEntry($paymentEntry);
                        $payment->delete();
                    }
                }

                $bilty->deliveryAssignments()->delete();
                $bilty->delete();
            }

            foreach ($manifest->vendorPayments as $vp) {
                if ($vp->journal_entry_id) {
                    $this->accountingService->softDeleteJournalEntry(JournalEntry::find($vp->journal_entry_id));
                }
                $vp->delete();
            }

            if ($manifest->journal_entry_id) {
                $this->accountingService->softDeleteJournalEntry(JournalEntry::find($manifest->journal_entry_id));
            }

            $manifest->delete();

            if ($manifest->status === 'draft') {
                return;
            }
            if ($partyIds->isNotEmpty()) {
                Party::whereIn('id', $partyIds)->get()->each->recalculateBalance();
            }
            $manifest->vendor?->recalculateBalance();
        });

        return redirect()->route('truck-arrivals.index')
            ->with('success', "Voucher {$code} moved to trash.");
    }

    /**
     * Restore a soft-deleted manifest along with related records and accounting entries.
     */
    public function restore(string $code): RedirectResponse
    {
        $manifest = TruckArrival::onlyTrashed()->where('code', $code)->firstOrFail();

        DB::transaction(function () use ($manifest): void {
            $manifest->restore();

            if ($manifest->journal_entry_id) {
                $this->accountingService->restoreJournalEntry(
                    JournalEntry::withTrashed()->find($manifest->journal_entry_id)
                );
            }

            foreach ($manifest->vendorPayments()->onlyTrashed()->get() as $vp) {
                if ($vp->journal_entry_id) {
                    $this->accountingService->restoreJournalEntry(
                        JournalEntry::withTrashed()->find($vp->journal_entry_id)
                    );
                }
                $vp->restore();
            }

            $trashedBilties = $manifest->bilties()->onlyTrashed()->get();
            $partyIds = $trashedBilties->pluck('party_id')->filter()->unique()->values();

            foreach ($trashedBilties as $bilty) {
                $bilty->deliveryAssignments()->onlyTrashed()->restore();

                foreach ($bilty->payments()->onlyTrashed()->get() as $payment) {
                    $paymentEntry = JournalEntry::withTrashed()
                        ->where('reference_type', 'payment')
                        ->where('reference_id', $payment->id)
                        ->first();
                    $this->accountingService->restoreJournalEntry($paymentEntry);
                    $payment->restore();
                }

                $bilty->restore();
            }

            if ($manifest->status === 'draft') {
                return;
            }
            if ($partyIds->isNotEmpty()) {
                Party::whereIn('id', $partyIds)->get()->each->recalculateBalance();
            }
            $manifest->vendor?->recalculateBalance();
        });

        return redirect()->route('truck-arrivals.index')
            ->with('success', "Voucher {$code} restored successfully.");
    }

    /**
     * Show Step 2: Allocate Consignees & Package Details for an Inward Voucher.
     */
    public function showAllocate(string $code): View
    {
        $manifest = TruckArrival::nonDraft()->with(['bilties.party', 'bilties.deliveryStaff', 'vendor', 'truck'])
            ->where('code', $code)
            ->firstOrFail();

        $parties = Party::where('is_active', true)->orderBy('name')->get();
        $deliveryStaff = DeliveryStaff::where('is_active', true)->orderBy('name')->get();

        return view('truck-arrivals.allocate', [
            'manifest' => $manifest,
            'parties' => $parties,
            'deliveryStaff' => $deliveryStaff,
        ]);
    }

    /**
     * Save Step 2: Update Consignee and Package allocations for an Inward Voucher.
     */
    public function saveAllocate(Request $request, string $code): RedirectResponse
    {
        $manifest = TruckArrival::nonDraft()->with(['bilties.payments', 'bilties.deliveryAssignments'])->where('code', $code)->firstOrFail();
        $allocations = $request->input('bilties', []);

        DB::transaction(function () use ($manifest, $allocations): void {
            foreach ($allocations as $biltyId => $data) {
                $bilty = $manifest->bilties->firstWhere('id', (int) $biltyId);
                if (! $bilty) {
                    continue;
                }

                $partyId = ! empty($data['party_id']) ? (int) $data['party_id'] : null;
                $deliveryStaffId = ! empty($data['delivery_staff_id']) ? (int) $data['delivery_staff_id'] : null;
                $receiverName = ! empty($data['receiver_name']) ? trim((string) $data['receiver_name']) : ($partyId ? Party::where('id', $partyId)->value('name') : 'Walk-in Customer');

                $party = $partyId ? Party::find($partyId) : null;
                if ($party && $party->is_monthly_credit) {
                    $paymentType = 'monthly_credit';
                } else {
                    $paymentType = $data['payment_type'] ?? $bilty->payment_type;
                }

                $bilty->party_id = $partyId;
                $bilty->delivery_staff_id = $deliveryStaffId;
                $bilty->receiver_name = $receiverName;
                $bilty->receiver_phone = $data['receiver_phone'] ?? $bilty->receiver_phone;
                $bilty->receiver_address = $data['receiver_address'] ?? $bilty->receiver_address;
                $bilty->item_name = ! empty($data['item_name']) ? trim((string) $data['item_name']) : $bilty->item_name;
                $bilty->booked_packages = ! empty($data['booked_packages']) ? (int) $data['booked_packages'] : $bilty->booked_packages;
                $bilty->received_packages = ! empty($data['received_packages']) ? (int) $data['received_packages'] : $bilty->received_packages;
                $bilty->payment_type = $paymentType;

                $existingPaid = (float) $bilty->paid_amount;
                $hasPayments = $existingPaid > 0.0 || ($bilty->relationLoaded('payments') ? $bilty->payments->isNotEmpty() : $bilty->payments()->exists());

                if ($hasPayments) {
                    $paidAmount = $existingPaid > 0.0 ? $existingPaid : (float) ($bilty->relationLoaded('payments') ? $bilty->payments->sum('amount') : $bilty->payments()->sum('amount'));
                } elseif ($paymentType === 'paid') {
                    $paidAmount = (float) $bilty->net_amount;
                } else {
                    $paidAmount = 0.00;
                }

                $balanceAmount = max(0.00, round((float) $bilty->net_amount - $paidAmount, 2));
                $paymentStatus = ($balanceAmount <= 0.00) ? 'paid' : 'unpaid';

                $bilty->paid_amount = $paidAmount;
                $bilty->balance_amount = $balanceAmount;
                $bilty->payment_status = $paymentStatus;

                if ($deliveryStaffId) {
                    if ($bilty->delivery_status === 'in_warehouse') {
                        $bilty->delivery_status = 'assigned';
                    }
                    $assignment = $bilty->deliveryAssignments()->latest('id')->first();
                    if (! $assignment) {
                        $assignment = $bilty->deliveryAssignments()->create([
                            'status' => 'assigned',
                            'dispatched_at' => Carbon::now(),
                        ]);
                    }
                    $assignment->staff()->sync([$deliveryStaffId]);
                }

                $bilty->save();

                if ($party) {
                    $this->accountingService->ensureAccountForParty($party);
                    if ($paymentType === 'monthly_credit') {
                        $party->balance = (float) $party->bilties()->where('payment_type', 'monthly_credit')->sum('balance_amount');
                        $party->saveQuietly();
                    }
                }
            }
        });

        return redirect()->route('truck-arrivals.show', $manifest->code)
            ->with('success', 'Consignees, delivery staff, and bilty details updated successfully.');
    }

    /**
     * Bulk assign delivery staff to multiple warehouse bilties within this arrival.
     */
    public function bulkAssignStaff(Request $request, string $code): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'bilty_ids' => ['required', 'array', 'min:1'],
            'bilty_ids.*' => ['required', 'integer', 'exists:bilties,id'],
            'delivery_staff_id' => ['required', 'integer', 'exists:delivery_staff,id'],
        ]);

        $manifest = TruckArrival::nonDraft()->where('code', $code)->firstOrFail();
        $deliveryStaffId = (int) $validated['delivery_staff_id'];
        $staff = DeliveryStaff::findOrFail($deliveryStaffId);

        $bilties = $manifest->bilties()
            ->whereIn('id', $validated['bilty_ids'])
            ->where('delivery_status', 'in_warehouse')
            ->get();

        if ($bilties->isEmpty()) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'No eligible bilties found in warehouse for assignment.',
                ], 422);
            }

            return redirect()->back()->with('error', 'No eligible bilties found in warehouse for assignment.');
        }

        DB::transaction(function () use ($bilties, $deliveryStaffId): void {
            foreach ($bilties as $bilty) {
                $bilty->delivery_staff_id = $deliveryStaffId;
                $bilty->delivery_status = 'out_for_delivery';
                $bilty->save();

                $assignment = DeliveryAssignment::create([
                    'bilty_id' => $bilty->id,
                    'status' => 'dispatched',
                    'dispatched_at' => Carbon::now(),
                ]);
                $assignment->staff()->sync([$deliveryStaffId]);
            }
        });

        $count = $bilties->count();
        $message = "Successfully assigned {$count} " . ($count === 1 ? 'bilty' : 'bilties') . " to {$staff->name} for delivery.";

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => [
                    'assigned_count' => $count,
                    'delivery_staff_id' => $deliveryStaffId,
                    'delivery_staff_name' => $staff->name,
                    'delivery_status' => 'out_for_delivery',
                ],
            ]);
        }

        return redirect()->back()->with('success', $message);
    }
}
