<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Party;
use App\Services\CodeGeneratorService;
use Illuminate\Database\Seeder;

class PartySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $parties = [
            [
                'name' => 'Al-Karam Fabrics',
                'phone' => '0300-1122334',
                'address' => 'Karkhana Bazar, Cloth Market, Sargodha',
                'is_monthly_credit' => true,
                'credit_limit' => 200000.0,
                'balance' => 35000.0,
                'is_active' => true,
            ],
            [
                'name' => 'Sitara Auto Spares',
                'phone' => '0321-4455667',
                'address' => 'Fatima Jinnah Road, Auto Market, Sargodha',
                'is_monthly_credit' => true,
                'credit_limit' => 150000.0,
                'balance' => 48500.0,
                'is_active' => true,
            ],
            [
                'name' => 'Chenab Garments',
                'phone' => '0333-9988112',
                'address' => 'Satellite Town, Commercial Center, Sargodha',
                'is_monthly_credit' => true,
                'credit_limit' => 300000.0,
                'balance' => 82000.0,
                'is_active' => true,
            ],
            [
                'name' => 'Haji Goods Traders',
                'phone' => '0302-3344556',
                'address' => 'General Bus Stand, Godown #4, Sargodha',
                'is_monthly_credit' => false,
                'credit_limit' => null,
                'balance' => 0.0,
                'is_active' => true,
            ],
            [
                'name' => 'Madina Electronics',
                'phone' => '0312-7788990',
                'address' => 'Trust Plaza, Shop #12, Sargodha',
                'is_monthly_credit' => false,
                'credit_limit' => null,
                'balance' => 0.0,
                'is_active' => true,
            ],
            [
                'name' => 'Zubair Machinery Store',
                'phone' => '0344-5566778',
                'address' => 'Sargodha Main Bypass, Machine Market, Sargodha',
                'is_monthly_credit' => false,
                'credit_limit' => null,
                'balance' => 0.0,
                'is_active' => true,
            ],
        ];

        $codeGenerator = app(CodeGeneratorService::class);

        foreach ($parties as $partyData) {
            $existing = Party::where('name', $partyData['name'])->first();
            if (! $existing) {
                $code = $codeGenerator->generate('PR', 'parties');
                Party::create(array_merge($partyData, ['code' => $code]));
            }
        }
    }
}
