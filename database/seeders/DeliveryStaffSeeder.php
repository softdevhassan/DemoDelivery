<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\DeliveryStaff;
use App\Services\CodeGeneratorService;
use Illuminate\Database\Seeder;

class DeliveryStaffSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $staffMembers = [
            [
                'name' => 'Tariq Mehmood',
                'phone' => '0301-7788991',
                'cnic' => '38403-1234567-1',
                'vehicle_type' => 'Loader Rickshaw',
                'vehicle_reg_no' => 'SGA-8821',
                'is_active' => true,
            ],
            [
                'name' => 'Imran Ali',
                'phone' => '0322-6655443',
                'cnic' => '38403-9876543-3',
                'vehicle_type' => 'Motorcycle',
                'vehicle_reg_no' => 'SGL-4120',
                'is_active' => true,
            ],
            [
                'name' => 'Bilal Shah',
                'phone' => '0334-1122334',
                'cnic' => '38403-5544332-5',
                'vehicle_type' => 'Suzuki Ravi Pickup',
                'vehicle_reg_no' => 'SGA-1992',
                'is_active' => true,
            ],
            [
                'name' => 'Kashif Raza',
                'phone' => '0346-9988776',
                'cnic' => '38403-7766554-7',
                'vehicle_type' => 'Motorcycle',
                'vehicle_reg_no' => 'SGM-7711',
                'is_active' => true,
            ],
        ];

        $codeGenerator = app(CodeGeneratorService::class);

        foreach ($staffMembers as $staffData) {
            $existing = DeliveryStaff::where('cnic', $staffData['cnic'])->first();
            if (! $existing) {
                $code = $codeGenerator->generate('DS', 'delivery_staff');
                DeliveryStaff::create(array_merge($staffData, ['code' => $code]));
            }
        }
    }
}
