<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Truck;
use App\Services\CodeGeneratorService;
use Illuminate\Database\Seeder;

class TruckSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $trucks = [
            [
                'truck_no' => 'LES-4521',
                'driver_name' => 'Muhammad Akram',
                'driver_phone' => '0300-4521890',
                'transporter_name' => 'Niazi Goods Forwarding',
                'notes' => 'Bedford 6-Wheeler Long Body, route Lahore-Faisalabad',
                'is_active' => true,
            ],
            [
                'truck_no' => 'TKA-8812',
                'driver_name' => 'Tariq Mahmood',
                'driver_phone' => '0321-8812345',
                'transporter_name' => 'Faisal Movers Cargo Fleet',
                'notes' => 'Hino FB Super Cargo, heavy machinery carrier',
                'is_active' => true,
            ],
            [
                'truck_no' => 'LX-2041',
                'driver_name' => 'Ghulam Abbas',
                'driver_phone' => '0333-2041789',
                'transporter_name' => 'Khan Brothers Logistics',
                'notes' => 'Isuzu Forward 10-Wheeler, cloth and yarn transport',
                'is_active' => true,
            ],
            [
                'truck_no' => 'GA-9011',
                'driver_name' => 'Sarfraz Ahmad',
                'driver_phone' => '0345-9011223',
                'transporter_name' => 'Al-Madina Goods Transport',
                'notes' => 'Mazda T3500 Medium Cargo, local dispatch standby',
                'is_active' => true,
            ],
        ];

        $codeGenerator = app(CodeGeneratorService::class);

        foreach ($trucks as $truckData) {
            $existing = Truck::where('truck_no', $truckData['truck_no'])->first();
            if (! $existing) {
                $code = $codeGenerator->generate('TR', 'trucks');
                Truck::create(array_merge($truckData, ['code' => $code]));
            }
        }
    }
}
