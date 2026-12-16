<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Truck;
use App\Services\CodeGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CodeGeneratorServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_generates_code_in_expected_format(): void
    {
        $service = new CodeGeneratorService();
        $date = Carbon::create(2026, 11, 1);

        $code = $service->generate('TR', 'trucks', 'code', $date);

        // Format: TR + 261101 + 001 = TR261101001
        $this->assertSame('TR261101001', $code);
    }

    public function test_it_increments_sequence_for_same_day(): void
    {
        $service = new CodeGeneratorService();
        $date = Carbon::create(2026, 11, 1);

        Truck::create([
            'code' => 'TR261101001',
            'truck_no' => 'LES-1111',
            'is_active' => true,
        ]);

        $nextCode = $service->generate('TR', 'trucks', 'code', $date);
        $this->assertSame('TR261101002', $nextCode);

        Truck::create([
            'code' => $nextCode,
            'truck_no' => 'LES-2222',
            'is_active' => true,
        ]);

        $thirdCode = $service->generate('TR', 'trucks', 'code', $date);
        $this->assertSame('TR261101003', $thirdCode);
    }

    public function test_sequence_resets_on_different_day(): void
    {
        $service = new CodeGeneratorService();
        $date1 = Carbon::create(2026, 11, 1);
        $date2 = Carbon::create(2026, 11, 2);

        Truck::create([
            'code' => 'TR261101001',
            'truck_no' => 'LES-1111',
            'is_active' => true,
        ]);

        $codeDay2 = $service->generate('TR', 'trucks', 'code', $date2);
        $this->assertSame('TR261102001', $codeDay2);
    }

    public function test_it_converts_prefix_to_uppercase(): void
    {
        $service = new CodeGeneratorService();
        $date = Carbon::create(2026, 11, 1);

        $code = $service->generate('bl', 'bilties', 'code', $date);
        $this->assertStringStartsWith('BL261101', $code);
    }
}
