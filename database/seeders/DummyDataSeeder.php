<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DummyDataSeeder extends Seeder
{
    /**
     * Seed comprehensive demo transactions, trucks, delivery staff (including Imran Ali), parties, arrivals, bilties, and payments.
     */
    public function run(): void
    {
        $this->call([
            TruckSeeder::class,
            DeliveryStaffSeeder::class,
            PartySeeder::class,
            TruckArrivalSeeder::class,
        ]);
    }
}
