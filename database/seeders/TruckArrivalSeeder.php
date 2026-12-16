<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Bilty;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryStaff;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use App\Services\CodeGeneratorService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class TruckArrivalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $codeGen = app(CodeGeneratorService::class);

        $admin = User::where('email', 'admin@demodelivery.test')->first() ?? User::first();
        $adminId = $admin?->id;

        $truck1 = Truck::where('truck_no', 'LES-4521')->first();
        $truck2 = Truck::where('truck_no', 'TKA-8812')->first();

        $parties = Party::all()->keyBy('name');
        $staff = DeliveryStaff::all()->keyBy('name');

        if (! $truck1 || ! $truck2) {
            return;
        }

        // ==========================================
        // MANIFEST 1: LES-4521
        // ==========================================
        $arrival1 = TruckArrival::firstOrCreate(
            ['challan_no' => 'LHR-2611-01'],
            [
                'code' => $codeGen->generate('TA', 'truck_arrivals'),
                'truck_id' => $truck1->id,
                'arrival_date' => Carbon::today(),
                'origin_station' => 'Lahore',
                'driver_name' => $truck1->driver_name,
                'driver_phone' => $truck1->driver_phone,
                'declared_bilty_count' => 18,
                'actual_bilty_count' => 18,
                'declared_voucher_amount' => 62500.0,
                'total_freight_amount' => 0.0,
                'status' => 'finalized',
                'notes' => 'Morning arrival from Lahore Badami Bagh terminal.',
            ]
        );

        $manifest1Biltys = [
            [
                'manual_bilty_no' => '88201',
                'party_name' => 'Al-Karam Fabrics',
                'receiver_name' => 'Al-Karam Fabrics',
                'receiver_phone' => '0300-1122334',
                'receiver_address' => 'Karkhana Bazar, Cloth Market, Sargodha',
                'sender_name' => 'Shah Alam Market, Lahore',
                'item_name' => 'Cotton Lawn Bales',
                'booked' => 12,
                'received' => 12,
                'freight' => 3500.0,
                'labour' => 150.0,
                'other' => 50.0,
                'payment_type' => 'monthly_credit',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'unpaid',
            ],
            [
                'manual_bilty_no' => '88202',
                'party_name' => 'Sitara Auto Spares',
                'receiver_name' => 'Sitara Auto Spares',
                'receiver_phone' => '0321-4455667',
                'receiver_address' => 'Fatima Jinnah Road, Auto Market, Sargodha',
                'sender_name' => 'Badami Bagh Auto Market, Lahore',
                'item_name' => 'Brake Shoe Sets',
                'booked' => 8,
                'received' => 8,
                'freight' => 2200.0,
                'labour' => 100.0,
                'other' => 50.0,
                'payment_type' => 'monthly_credit',
                'delivery_status' => 'assigned',
                'payment_status' => 'unpaid',
                'assign_staff' => ['Tariq Mehmood'],
            ],
            [
                'manual_bilty_no' => '88203',
                'receiver_name' => 'Mian Textile Mills',
                'receiver_phone' => '0300-8877665',
                'receiver_address' => 'Small Industries Estate, Sargodha',
                'sender_name' => 'Azam Cloth Market, Lahore',
                'item_name' => 'Polyester Yarn Spools',
                'booked' => 15,
                'received' => 13, // Shortage of 2
                'freight' => 4800.0,
                'labour' => 200.0,
                'other' => 100.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'unpaid',
            ],
            [
                'manual_bilty_no' => '88204',
                'party_name' => 'Chenab Garments',
                'receiver_name' => 'Chenab Garments',
                'receiver_phone' => '0333-9988112',
                'receiver_address' => 'Faisalabad Road Industrial Area, Sargodha',
                'sender_name' => 'Brandreth Road, Lahore',
                'item_name' => 'Embroidery Bundles',
                'booked' => 10,
                'received' => 10,
                'freight' => 3000.0,
                'labour' => 150.0,
                'other' => 50.0,
                'payment_type' => 'monthly_credit',
                'delivery_status' => 'out_for_delivery',
                'payment_status' => 'unpaid',
                'assign_staff' => ['Imran Ali'],
            ],
            [
                'manual_bilty_no' => '88205',
                'receiver_name' => 'Saeed Electric Store',
                'receiver_phone' => '0321-7766554',
                'receiver_address' => 'Rail Bazaar, Sargodha',
                'sender_name' => 'Hall Road Electronics, Lahore',
                'item_name' => 'Copper Wiring Rolls',
                'booked' => 6,
                'received' => 6,
                'freight' => 1800.0,
                'labour' => 100.0,
                'other' => 0.0,
                'payment_type' => 'paid',
                'delivery_status' => 'delivered',
                'payment_status' => 'paid',
                'assign_staff' => ['Bilal Shah'],
            ],
            [
                'manual_bilty_no' => '88206',
                'receiver_name' => 'Raza Autos',
                'receiver_phone' => '0333-1122445',
                'receiver_address' => 'Liaquat Market, Sargodha',
                'sender_name' => 'Montgomery Road Spares, Lahore',
                'item_name' => 'Motorcycle Chains & Sprockets',
                'booked' => 20,
                'received' => 20,
                'freight' => 5500.0,
                'labour' => 200.0,
                'other' => 100.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'delivered',
                'payment_status' => 'paid',
                'assign_staff' => ['Kashif Raza'],
                'full_payment' => true,
            ],
            [
                'manual_bilty_no' => '88207',
                'receiver_name' => 'Bismillah Cloth House',
                'receiver_phone' => '0345-2233445',
                'receiver_address' => 'Anarkali Bazaar, Sargodha',
                'sender_name' => 'Ichhra Bazaar, Lahore',
                'item_name' => 'Printed Silk Thaan',
                'booked' => 7,
                'received' => 7,
                'freight' => 2500.0,
                'labour' => 100.0,
                'other' => 50.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'delivered',
                'payment_status' => 'partial',
                'assign_staff' => ['Imran Ali'],
                'partial_payment' => 1500.0,
            ],
            [
                'manual_bilty_no' => '88208',
                'party_name' => 'Haji Goods Traders',
                'receiver_name' => 'Haji Goods Traders',
                'receiver_phone' => '0302-3344556',
                'receiver_address' => 'Railway Road, Godown #4, Sargodha',
                'sender_name' => 'Circular Road Chemical Market, Lahore',
                'item_name' => 'Chemical Drums',
                'booked' => 4,
                'received' => 4,
                'freight' => 3200.0,
                'labour' => 200.0,
                'other' => 100.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'unpaid',
            ],
            [
                'manual_bilty_no' => '88209',
                'party_name' => 'Madina Electronics',
                'receiver_name' => 'Madina Electronics',
                'receiver_phone' => '0312-7788990',
                'receiver_address' => 'Trust Plaza, Shop #12, Sargodha',
                'sender_name' => 'Hall Road, Lahore',
                'item_name' => 'Ceiling Fan Cartons',
                'booked' => 10,
                'received' => 9, // Shortage of 1
                'freight' => 2800.0,
                'labour' => 150.0,
                'other' => 50.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'unpaid',
            ],
            [
                'manual_bilty_no' => '88210',
                'receiver_name' => 'Naveed Hardware',
                'receiver_phone' => '0301-4455889',
                'receiver_address' => 'Kotwali Road, Sargodha',
                'sender_name' => 'Landa Bazaar Hardware, Lahore',
                'item_name' => 'Galvanized Screws & Nuts',
                'booked' => 14,
                'received' => 14,
                'freight' => 2400.0,
                'labour' => 100.0,
                'other' => 0.0,
                'payment_type' => 'paid',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'paid',
            ],
            [
                'manual_bilty_no' => '88211',
                'party_name' => 'Zubair Machinery Store',
                'receiver_name' => 'Zubair Machinery Store',
                'receiver_phone' => '0344-5566778',
                'receiver_address' => 'Khushab Road Bypass, Sargodha',
                'sender_name' => 'Badami Bagh Heavy Machinery, Lahore',
                'item_name' => 'Flange Bearings & Bushings',
                'booked' => 5,
                'received' => 5,
                'freight' => 3600.0,
                'labour' => 150.0,
                'other' => 50.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'assigned',
                'payment_status' => 'unpaid',
                'assign_staff' => ['Tariq Mehmood', 'Bilal Shah'], // Multi-staff!
            ],
            [
                'manual_bilty_no' => '88212',
                'receiver_name' => 'Usman Plastic Works',
                'receiver_phone' => '0323-9988771',
                'receiver_address' => 'Small Industrial Estate, Sargodha',
                'sender_name' => 'Daroghawala Industrial Hub, Lahore',
                'item_name' => 'Plastic Granules Bags',
                'booked' => 25,
                'received' => 25,
                'freight' => 7200.0,
                'labour' => 300.0,
                'other' => 100.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'out_for_delivery',
                'payment_status' => 'unpaid',
                'assign_staff' => ['Tariq Mehmood'],
            ],
            [
                'manual_bilty_no' => '88213',
                'receiver_name' => 'Pak Chemical Agency',
                'receiver_phone' => '0332-5544332',
                'receiver_address' => 'Shaheen Chowk, Sargodha',
                'sender_name' => 'Shah Alam Gate Chemical Hub, Lahore',
                'item_name' => 'Soda Ash Sacks',
                'booked' => 12,
                'received' => 12,
                'freight' => 4100.0,
                'labour' => 180.0,
                'other' => 70.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'unpaid',
            ],
            [
                'manual_bilty_no' => '88214',
                'receiver_name' => 'Anwar Sanitary Store',
                'receiver_phone' => '0344-6677889',
                'receiver_address' => 'Satellite Town, Sargodha',
                'sender_name' => 'Ferozepur Road Sanitary Market, Lahore',
                'item_name' => 'Ceramic Tiles Boxes',
                'booked' => 18,
                'received' => 16, // Shortage of 2
                'freight' => 5000.0,
                'labour' => 200.0,
                'other' => 100.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'unpaid',
            ],
            [
                'manual_bilty_no' => '88215',
                'receiver_name' => 'Kausar Stationery Mart',
                'receiver_phone' => '0300-3322119',
                'receiver_address' => 'Katchery Bazaar, Sargodha',
                'sender_name' => 'Urdu Bazaar Paper Market, Lahore',
                'item_name' => 'A4 Paper Reams',
                'booked' => 30,
                'received' => 30,
                'freight' => 3800.0,
                'labour' => 150.0,
                'other' => 50.0,
                'payment_type' => 'paid',
                'delivery_status' => 'delivered',
                'payment_status' => 'paid',
                'assign_staff' => ['Kashif Raza'],
            ],
            [
                'manual_bilty_no' => '88216',
                'receiver_name' => 'Sultan Leather Works',
                'receiver_phone' => '0313-8899001',
                'receiver_address' => 'General Bus Stand Commercial Zone, Sargodha',
                'sender_name' => 'Chamberlain Road Leather Market, Lahore',
                'item_name' => 'Processed Leather Sole Sheets',
                'booked' => 8,
                'received' => 8,
                'freight' => 2900.0,
                'labour' => 120.0,
                'other' => 60.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'delivered',
                'payment_status' => 'paid',
                'assign_staff' => ['Bilal Shah'],
                'full_payment' => true,
            ],
            [
                'manual_bilty_no' => '88217',
                'receiver_name' => 'Gulzar Printing Press',
                'receiver_phone' => '0322-1144778',
                'receiver_address' => 'Sarafa Bazaar, Sargodha',
                'sender_name' => 'Royal Park Printing Market, Lahore',
                'item_name' => 'Offset Printing Inks',
                'booked' => 6,
                'received' => 6,
                'freight' => 1900.0,
                'labour' => 80.0,
                'other' => 20.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'unpaid',
            ],
            [
                'manual_bilty_no' => '88218',
                'receiver_name' => 'Kohinoor Traders',
                'receiver_phone' => '0335-7766551',
                'receiver_address' => 'Lahore Road Bypass, Sargodha',
                'sender_name' => 'Ravi Road Goods Terminal, Lahore',
                'item_name' => 'Corrugated Packaging Rolls',
                'booked' => 16,
                'received' => 16,
                'freight' => 3400.0,
                'labour' => 140.0,
                'other' => 60.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'unpaid',
            ],
        ];

        $this->seedBiltys($arrival1, $manifest1Biltys, $parties, $staff, $adminId, $codeGen);
        $arrival1->recalculateSummary();

        // ==========================================
        // MANIFEST 2: TKA-8812
        // ==========================================
        $arrival2 = TruckArrival::firstOrCreate(
            ['challan_no' => 'LHR-2611-02'],
            [
                'code' => $codeGen->generate('TA', 'truck_arrivals'),
                'truck_id' => $truck2->id,
                'arrival_date' => Carbon::today(),
                'origin_station' => 'Lahore',
                'driver_name' => $truck2->driver_name,
                'driver_phone' => $truck2->driver_phone,
                'declared_bilty_count' => 16,
                'actual_bilty_count' => 16,
                'declared_voucher_amount' => 54000.0,
                'total_freight_amount' => 0.0,
                'status' => 'finalized',
                'notes' => 'Afternoon heavy freight shipment from Lahore freight terminal.',
            ]
        );

        $manifest2Biltys = [
            [
                'manual_bilty_no' => '88301',
                'party_name' => 'Sitara Auto Spares',
                'receiver_name' => 'Sitara Auto Spares',
                'receiver_phone' => '0321-4455667',
                'receiver_address' => 'Fatima Jinnah Road, Sargodha',
                'sender_name' => 'Badami Bagh Auto Market, Lahore',
                'item_name' => 'Cylinder Head Blocks',
                'booked' => 4,
                'received' => 4,
                'freight' => 4500.0,
                'labour' => 200.0,
                'other' => 100.0,
                'payment_type' => 'monthly_credit',
                'delivery_status' => 'assigned',
                'payment_status' => 'unpaid',
                'assign_staff' => ['Bilal Shah'],
            ],
            [
                'manual_bilty_no' => '88302',
                'party_name' => 'Al-Karam Fabrics',
                'receiver_name' => 'Al-Karam Fabrics',
                'receiver_phone' => '0300-1122334',
                'receiver_address' => 'Karkhana Bazar, Sargodha',
                'sender_name' => 'Azam Cloth Market, Lahore',
                'item_name' => 'Printed Cambric Bundles',
                'booked' => 9,
                'received' => 9,
                'freight' => 2800.0,
                'labour' => 100.0,
                'other' => 50.0,
                'payment_type' => 'monthly_credit',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'unpaid',
            ],
            [
                'manual_bilty_no' => '88303',
                'receiver_name' => 'Jamil Pipe Store',
                'receiver_phone' => '0300-7788112',
                'receiver_address' => 'University Road, Sargodha',
                'sender_name' => 'Brandreth Road Iron & Steel, Lahore',
                'item_name' => 'GI Pipe Fittings & Elbows',
                'booked' => 15,
                'received' => 14, // Shortage of 1
                'freight' => 3300.0,
                'labour' => 150.0,
                'other' => 50.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'unpaid',
            ],
            [
                'manual_bilty_no' => '88304',
                'party_name' => 'Chenab Garments',
                'receiver_name' => 'Chenab Garments',
                'receiver_phone' => '0333-9988112',
                'receiver_address' => 'Small Industries Estate, Sargodha',
                'sender_name' => 'Shah Alam Textile Hub, Lahore',
                'item_name' => 'Industrial Sewing Thread Cones',
                'booked' => 20,
                'received' => 20,
                'freight' => 3800.0,
                'labour' => 200.0,
                'other' => 100.0,
                'payment_type' => 'monthly_credit',
                'delivery_status' => 'out_for_delivery',
                'payment_status' => 'unpaid',
                'assign_staff' => ['Tariq Mehmood'],
            ],
            [
                'manual_bilty_no' => '88305',
                'receiver_name' => 'Faisal Medical Store',
                'receiver_phone' => '0321-2244668',
                'receiver_address' => 'DHQ Teaching Hospital Road, Sargodha',
                'sender_name' => 'Lohari Gate Medicine Market, Lahore',
                'item_name' => 'Surgical Cotton Gauze Rolls',
                'booked' => 12,
                'received' => 12,
                'freight' => 2500.0,
                'labour' => 100.0,
                'other' => 0.0,
                'payment_type' => 'paid',
                'delivery_status' => 'delivered',
                'payment_status' => 'paid',
                'assign_staff' => ['Imran Ali'],
            ],
            [
                'manual_bilty_no' => '88306',
                'receiver_name' => 'Rashid General Store',
                'receiver_phone' => '0333-5566778',
                'receiver_address' => 'Urdu Bazaar, Sargodha',
                'sender_name' => 'Akbari Mandi Wholesale, Lahore',
                'item_name' => 'Safety Match Box Master Cartons',
                'booked' => 25,
                'received' => 25,
                'freight' => 3500.0,
                'labour' => 200.0,
                'other' => 100.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'delivered',
                'payment_status' => 'paid',
                'assign_staff' => ['Kashif Raza'],
                'full_payment' => true,
            ],
            [
                'manual_bilty_no' => '88307',
                'receiver_name' => 'Iqbal Metal Works',
                'receiver_phone' => '0345-8899112',
                'receiver_address' => 'Iron Market, Liaquat Road, Sargodha',
                'sender_name' => 'Misri Shah Metal Market, Lahore',
                'item_name' => 'Solid Brass Rods',
                'booked' => 6,
                'received' => 6,
                'freight' => 4200.0,
                'labour' => 200.0,
                'other' => 100.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'delivered',
                'payment_status' => 'partial',
                'assign_staff' => ['Tariq Mehmood'],
                'partial_payment' => 2000.0,
            ],
            [
                'manual_bilty_no' => '88308',
                'receiver_name' => 'Subhan Auto Workshop',
                'receiver_phone' => '0301-6677882',
                'receiver_address' => 'Satellite Town Commercial Area, Sargodha',
                'sender_name' => 'Montgomery Road Spares, Lahore',
                'item_name' => 'Truck Clutch Plates',
                'booked' => 10,
                'received' => 10,
                'freight' => 2900.0,
                'labour' => 150.0,
                'other' => 50.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'unpaid',
            ],
            [
                'manual_bilty_no' => '88309',
                'party_name' => 'Madina Electronics',
                'receiver_name' => 'Madina Electronics',
                'receiver_phone' => '0312-7788990',
                'receiver_address' => 'Trust Plaza, Sargodha',
                'sender_name' => 'Hall Road Electronics, Lahore',
                'item_name' => 'Modular Switch Sockets',
                'booked' => 14,
                'received' => 14,
                'freight' => 2100.0,
                'labour' => 70.0,
                'other' => 30.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'assigned',
                'payment_status' => 'unpaid',
                'assign_staff' => ['Imran Ali'],
            ],
            [
                'manual_bilty_no' => '88310',
                'receiver_name' => 'Shahid Rubber Industry',
                'receiver_phone' => '0314-2233556',
                'receiver_address' => 'Bhalwal Road, Sargodha',
                'sender_name' => 'Daroghawala Industrial, Lahore',
                'item_name' => 'Rubber Conveyor Belts',
                'booked' => 5,
                'received' => 5,
                'freight' => 4900.0,
                'labour' => 200.0,
                'other' => 100.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'unpaid',
            ],
            [
                'manual_bilty_no' => '88311',
                'receiver_name' => 'Zafar Glass Agency',
                'receiver_phone' => '0324-4455667',
                'receiver_address' => 'Block #12 Commercial, Sargodha',
                'sender_name' => 'Shah Alam Glass Market, Lahore',
                'item_name' => 'Sheet Glass Wooden Crates',
                'booked' => 8,
                'received' => 7, // Shortage of 1
                'freight' => 4600.0,
                'labour' => 200.0,
                'other' => 100.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'unpaid',
            ],
            [
                'manual_bilty_no' => '88312',
                'receiver_name' => 'Akbar Tool Agency',
                'receiver_phone' => '0334-8899223',
                'receiver_address' => 'Old Civil Lines, Sargodha',
                'sender_name' => 'Brandreth Road Tools, Lahore',
                'item_name' => 'Hand Tool Kits',
                'booked' => 16,
                'received' => 16,
                'freight' => 3200.0,
                'labour' => 150.0,
                'other' => 50.0,
                'payment_type' => 'paid',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'paid',
            ],
            [
                'manual_bilty_no' => '88313',
                'receiver_name' => 'Mughal Tyre Center',
                'receiver_phone' => '0346-1122338',
                'receiver_address' => 'General Bus Stand, Sargodha',
                'sender_name' => 'Montgomery Road Tyre Hub, Lahore',
                'item_name' => 'Motorcycle Tubeless Tyres',
                'booked' => 20,
                'received' => 20,
                'freight' => 5700.0,
                'labour' => 200.0,
                'other' => 100.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'out_for_delivery',
                'payment_status' => 'unpaid',
                'assign_staff' => ['Bilal Shah'],
            ],
            [
                'manual_bilty_no' => '88314',
                'receiver_name' => 'National Electric Store',
                'receiver_phone' => '0302-9988117',
                'receiver_address' => 'Zafar Colony, Sargodha',
                'sender_name' => 'Hall Road Lighting Market, Lahore',
                'item_name' => 'LED Slim Panel Lights',
                'booked' => 12,
                'received' => 12,
                'freight' => 2600.0,
                'labour' => 120.0,
                'other' => 80.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'unpaid',
            ],
            [
                'manual_bilty_no' => '88315',
                'receiver_name' => 'Farhan Cloth Merchant',
                'receiver_phone' => '0322-4466880',
                'receiver_address' => 'Rail Bazaar, Sargodha',
                'sender_name' => 'Azam Cloth Market, Lahore',
                'item_name' => 'Cotton Poplin Bundles',
                'booked' => 11,
                'received' => 11,
                'freight' => 3100.0,
                'labour' => 140.0,
                'other' => 60.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'delivered',
                'payment_status' => 'paid',
                'assign_staff' => ['Kashif Raza'],
                'full_payment' => true,
            ],
            [
                'manual_bilty_no' => '88316',
                'receiver_name' => 'Ghazi Agro Supplies',
                'receiver_phone' => '0336-3355779',
                'receiver_address' => 'Ghallah Mandi (Grain Market), Sargodha',
                'sender_name' => 'Badami Bagh Machinery Market, Lahore',
                'item_name' => 'Pesticide Hand Spray Pumps',
                'booked' => 7,
                'received' => 7,
                'freight' => 3100.0,
                'labour' => 100.0,
                'other' => 50.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'unpaid',
            ],
        ];

        $this->seedBiltys($arrival2, $manifest2Biltys, $parties, $staff, $adminId, $codeGen);
        $arrival2->recalculateSummary();
    }

    /**
     * Helper to create biltys, assignments, and payments for a manifest.
     *
     * @param  array<int, array<string, mixed>>  $biltyList
     * @param  \Illuminate\Database\Eloquent\Collection<string, Party>  $parties
     * @param  \Illuminate\Database\Eloquent\Collection<string, DeliveryStaff>  $staff
     */
    private function seedBiltys(
        TruckArrival $arrival,
        array $biltyList,
        $parties,
        $staff,
        ?int $adminId,
        CodeGeneratorService $codeGen
    ): void {
        foreach ($biltyList as $item) {
            $party = isset($item['party_name']) ? ($parties[$item['party_name']] ?? null) : null;
            $net = $item['freight'] + $item['labour'] + $item['other'];
            $shortage = max(0, $item['booked'] - $item['received']);

            $existing = Bilty::where('truck_arrival_id', $arrival->id)
                ->where('manual_bilty_no', $item['manual_bilty_no'])
                ->first();

            if (! $existing) {
                $code = $codeGen->generate('BL', 'bilties');

                $bilty = Bilty::create([
                    'code' => $code,
                    'truck_arrival_id' => $arrival->id,
                    'party_id' => $party?->id,
                    'manual_bilty_no' => $item['manual_bilty_no'],
                    'receiver_name' => $item['receiver_name'],
                    'receiver_phone' => $item['receiver_phone'],
                    'receiver_address' => $item['receiver_address'],
                    'sender_name' => $item['sender_name'] ?? 'Booking Office',
                    'item_name' => $item['item_name'],
                    'weight' => $item['weight'] ?? (string) ($item['booked'] * 15) . ' kg',
                    'booked_packages' => $item['booked'],
                    'received_packages' => $item['received'],
                    'shortage_packages' => $shortage,
                    'freight_amount' => $item['freight'],
                    'labour_amount' => $item['labour'],
                    'other_charges' => $item['other'],
                    'net_amount' => $net,
                    'paid_amount' => $item['payment_type'] === 'paid' ? $net : 0.0,
                    'balance_amount' => $item['payment_type'] === 'paid' ? 0.0 : $net,
                    'payment_type' => $item['payment_type'],
                    'delivery_status' => $item['delivery_status'],
                    'payment_status' => $item['payment_status'],
                ]);

                // Create assignment if assigned or out for delivery
                if (! empty($item['assign_staff'])) {
                    $daCode = $codeGen->generate('DA', 'delivery_assignments');
                    $assignment = DeliveryAssignment::create([
                        'code' => $daCode,
                        'bilty_id' => $bilty->id,
                        'dispatched_at' => Carbon::now()->subHours(2),
                        'completed_at' => $item['delivery_status'] === 'delivered' ? Carbon::now()->subMinutes(30) : null,
                        'status' => $item['delivery_status'] === 'delivered' ? 'delivered' : 'dispatched',
                        'notes' => 'Dispatched via run sheet.',
                    ]);

                    foreach ($item['assign_staff'] as $staffName) {
                        if (isset($staff[$staffName])) {
                            $assignment->staff()->attach($staff[$staffName]->id);
                        }
                    }
                }

                // If full payment made
                if (! empty($item['full_payment'])) {
                    $collectingStaff = ! empty($item['assign_staff']) ? ($staff[$item['assign_staff'][0]] ?? null) : null;
                    $bilty->recordPayment(
                        amount: $net,
                        method: 'cash',
                        staffId: $collectingStaff?->id,
                        receivedByUserId: $adminId,
                        notes: 'Full payment received by cashier at office counter.'
                    );
                }

                // If partial payment made
                if (! empty($item['partial_payment'])) {
                    $collectingStaff = ! empty($item['assign_staff']) ? ($staff[$item['assign_staff'][0]] ?? null) : null;
                    $bilty->recordPayment(
                        amount: (float) $item['partial_payment'],
                        method: 'cash',
                        staffId: $collectingStaff?->id,
                        receivedByUserId: $adminId,
                        notes: 'Installment #1 collected.'
                    );
                }
            }
        }
    }
}
