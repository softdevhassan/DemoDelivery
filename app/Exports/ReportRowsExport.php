<?php

declare(strict_types=1);

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

final class ReportRowsExport extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithStrictNullComparison
{
    public function __construct(private string $report, private Collection $records) {}

    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function array(): array
    {
        [$headings, $map] = match ($this->report) {
            'Vendors' => [
                ['Code', 'Vendor', 'City', 'Phone', 'Address', 'Status', 'Vouchers', 'Payable (Rs)'],
                fn ($v) => [$v->code, $v->name, $v->city, $v->phone, $v->address, $v->is_active ? 'Active' : 'Inactive', $v->truck_arrivals_count, (float) $v->balance],
            ],
            'Parties' => [
                ['Code', 'Party', 'Type', 'Phone', 'Address', 'Status', 'Bilties', 'Credit limit', 'Outstanding (Rs)'],
                fn ($p) => [$p->code, $p->name, $p->is_monthly_credit ? 'Monthly Credit' : 'COD', $p->phone, $p->address, $p->is_active ? 'Active' : 'Inactive', $p->bilties_count, (float) $p->credit_limit, (float) $p->balance],
            ],
            'Vouchers' => [
                ['Voucher', 'Challan', 'Arrival', 'Truck', 'Vendor', 'Driver', 'Bilties', 'Freight', 'Labour', 'Service', 'Net'],
                fn ($v) => [$v->code, $v->challan_no, $v->arrival_date?->format('Y-m-d'), $v->truck?->truck_no, $v->vendor?->name, $v->driver_name, $v->bilties->count(), $v->bilties->sum('freight_amount'), $v->bilties->sum('labour_amount'), $v->bilties->sum('other_charges'), $v->bilties->sum('net_amount')],
            ],
            'Payments' => [
                ['Code', 'Date', 'Bilty', 'Party', 'Method', 'Reference', 'Received by', 'Amount'],
                fn ($p) => [$p->code, $p->payment_date?->format('Y-m-d'), $p->bilty?->manual_bilty_no, $p->party?->name ?? $p->bilty?->receiver_name, $p->payment_method, $p->transaction_ref, $p->receivedBy?->name, (float) $p->amount],
            ],
            'Trucks' => [
                ['Code', 'Truck', 'Driver', 'Phone', 'Transporter', 'Vouchers'],
                fn ($t) => [$t->code, $t->truck_no, $t->driver_name, $t->driver_phone, $t->transporter_name, $t->truck_arrivals_count],
            ],
            'Delivery_Staff' => [
                ['Code', 'Name', 'Phone', 'Address', 'Vehicle', 'Registration', 'Status'],
                fn ($s) => [$s->code, $s->name, $s->phone, $s->address, $s->vehicle_type, $s->vehicle_reg_no, $s->is_active ? 'Active' : 'Inactive'],
            ],
        };

        return [$headings, ...$this->records->map($map)->values()->all()];
    }
}
