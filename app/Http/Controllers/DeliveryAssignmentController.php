<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\DeliveryAssignmentRequest;
use App\Models\Bilty;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryStaff;
use App\Services\CodeGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DeliveryAssignmentController extends Controller
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator
    ) {}

    /**
     * Assign one or more delivery staff members to a single bilty consignment.
     */
    public function store(DeliveryAssignmentRequest $request, Bilty $bilty): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $staffIds = array_map('intval', $validated['staff_ids']);
        $newDeliveryStatus = $validated['delivery_status'] ?? 'out_for_delivery';

        $assignment = DB::transaction(function () use ($bilty, $staffIds, $newDeliveryStatus, $validated): DeliveryAssignment {
            $code = $this->codeGenerator->generate('DA', 'delivery_assignments');

            /** @var DeliveryAssignment $assignment */
            $assignment = $bilty->deliveryAssignments()->create([
                'code' => $code,
                'dispatched_at' => Carbon::now(),
                'status' => 'dispatched',
                'notes' => $validated['notes'] ?? null,
            ]);

            $assignment->staff()->sync($staffIds);

            // Update bilty delivery status
            $bilty->delivery_status = $newDeliveryStatus;
            $bilty->save();

            return $assignment;
        });

        $assignment->load('staff');
        $staffNames = $assignment->staff->pluck('name')->join(', ');

        $message = sprintf('Bilty #%s assigned to %s (Status: Out for Delivery).', $bilty->manual_bilty_no, $staffNames);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => [
                    'bilty_code' => $bilty->code,
                    'delivery_status' => $bilty->delivery_status,
                    'staff_assigned' => $assignment->staff->pluck('name')->values()->all(),
                    'staff_ids' => $assignment->staff->pluck('id')->values()->all(),
                    'assignment' => [
                        'code' => $assignment->code,
                        'bilty_code' => $bilty->code,
                        'staff' => $staffNames,
                        'delivery_status' => $bilty->delivery_status,
                    ],
                ],
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Bulk assign multiple bilties to selected delivery staff and prepare run sheet link.
     */
    public function bulkAssign(DeliveryAssignmentRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $staffIds = array_map('intval', $validated['staff_ids']);
        $newDeliveryStatus = $validated['delivery_status'] ?? 'out_for_delivery';

        // Resolve bilties by IDs or codes
        $biltyQuery = Bilty::query();
        if (! empty($validated['bilty_ids'])) {
            $biltyQuery->whereIn('id', $validated['bilty_ids']);
        } elseif (! empty($validated['bilty_codes'])) {
            $biltyQuery->whereIn('code', $validated['bilty_codes']);
        } else {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'No bilties were selected for assignment.',
                ], 422);
            }

            return back()->with('error', 'No bilties were selected for assignment.');
        }

        $bilties = $biltyQuery->get();

        if ($bilties->isEmpty()) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Selected bilties could not be found.',
                ], 404);
            }

            return back()->with('error', 'Selected bilties could not be found.');
        }

        $createdAssignments = DB::transaction(function () use ($bilties, $staffIds, $newDeliveryStatus, $validated): array {
            $assignments = [];

            foreach ($bilties as $bilty) {
                $code = $this->codeGenerator->generate('DA', 'delivery_assignments');

                /** @var DeliveryAssignment $assignment */
                $assignment = $bilty->deliveryAssignments()->create([
                    'code' => $code,
                    'dispatched_at' => Carbon::now(),
                    'status' => 'dispatched',
                    'notes' => $validated['notes'] ?? 'Bulk assignment run sheet',
                ]);

                $assignment->staff()->sync($staffIds);

                $bilty->delivery_status = $newDeliveryStatus;
                $bilty->save();

                $assignments[] = $assignment;
            }

            return $assignments;
        });

        $staffList = DeliveryStaff::whereIn('id', $staffIds)->get();
        $staffNames = $staffList->pluck('name')->join(', ');
        $firstStaffCode = $staffList->first()?->code;

        $runSheetUrl = $firstStaffCode ? route('print.run-sheet.a4', $firstStaffCode) : null;

        $message = sprintf(
            'Successfully assigned %d bilties to %s.',
            count($bilties),
            $staffNames
        );

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => [
                    'count' => count($bilties),
                    'staff' => $staffNames,
                    'staff_assigned' => $staffList->pluck('name')->values()->all(),
                    'staff_ids' => $staffList->pluck('id')->values()->all(),
                    'delivery_status' => $newDeliveryStatus,
                    'bilty_codes' => $bilties->pluck('code')->values()->all(),
                    'run_sheet_url' => $runSheetUrl,
                ],
            ]);
        }

        return back()->with('success', $message);
    }
}
