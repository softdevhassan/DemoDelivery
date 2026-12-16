<?php

declare(strict_types=1);

namespace App\Exports;

use App\Models\Bilty;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BiltyRegisterExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    /**
     * @param array<string, mixed> $filters
     */
    public function __construct(
        protected array $filters = []
    ) {}

    /**
     * Fetch the filtered bilty collection.
     *
     * @return Collection<int, Bilty>
     */
    public function collection(): Collection
    {
        $query = Bilty::query()
            ->with([
                'truckArrival.truck',
                'party',
                'deliveryAssignments.staff',
            ])
            ->orderBy('id', 'desc');

        \App\Services\BiltyRegisterFilters::apply($query, new \Illuminate\Http\Request($this->filters));

        return $query->get();
    }

    /**
     * Headings for the Excel export.
     *
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'System Code',
            'Manual Bilty #',
            'Arrival Date',
            'Truck No',
            'Lahore Challan #',
            'Sender',
            'Receiver / Consignee',
            'Phone',
            'Delivery Address',
            'Item Description',
            'Booked Pkgs',
            'Received Pkgs',
            'Shortage Pkgs',
            'Freight (Rs.)',
            'Labour (Rs.)',
            'Other Charges (Rs.)',
            'Net Amount (Rs.)',
            'Paid Amount (Rs.)',
            'Balance Due (Rs.)',
            'Payment Mode',
            'Payment Status',
            'Delivery Status',
            'Assigned Staff',
        ];
    }

    /**
     * Map each Bilty row to export columns.
     *
     * @param Bilty $bilty
     * @return array<int, mixed>
     */
    public function map($bilty): array
    {
        $short = $bilty->shortage_packages > 0 ? $bilty->shortage_packages : max(0, $bilty->booked_packages - $bilty->received_packages);

        $staffNames = '';
        if ($bilty->relationLoaded('deliveryAssignments')) {
            $lastAssign = $bilty->deliveryAssignments->last();
            if ($lastAssign && $lastAssign->relationLoaded('staff')) {
                $staffNames = $lastAssign->staff->pluck('name')->join(', ');
            }
        }

        $paymentModeLabel = match ($bilty->payment_type) {
            'to_pay' => 'To Pay (COD)',
            'paid' => 'Paid (Lahore)',
            'monthly_credit' => 'Monthly Credit',
            default => $bilty->payment_type,
        };

        return [
            $bilty->code,
            $bilty->manual_bilty_no,
            $bilty->truckArrival && $bilty->truckArrival->arrival_date ? Carbon::parse($bilty->truckArrival->arrival_date)->format('Y-m-d') : '',
            $bilty->truckArrival?->truck?->truck_no ?? $bilty->truckArrival?->truck_no ?? '',
            $bilty->truckArrival?->challan_no ?? '',
            $bilty->sender_name ?? 'Lahore Consignor',
            $bilty->receiver_name,
            $bilty->receiver_phone ?? '',
            $bilty->receiver_address ?? '',
            $bilty->item_name,
            $bilty->booked_packages,
            $bilty->received_packages,
            $short,
            number_format((float) $bilty->freight_amount, 2, '.', ''),
            number_format((float) $bilty->labour_amount, 2, '.', ''),
            number_format((float) $bilty->other_charges, 2, '.', ''),
            number_format((float) $bilty->net_amount, 2, '.', ''),
            number_format((float) $bilty->paid_amount, 2, '.', ''),
            number_format((float) $bilty->balance_amount, 2, '.', ''),
            $paymentModeLabel,
            ucfirst($bilty->payment_status),
            str_replace('_', ' ', ucfirst($bilty->delivery_status)),
            $staffNames ?: 'Unassigned',
        ];
    }

    /**
     * Excel table styling.
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF0F172A'],
                ],
            ],
        ];
    }
}
