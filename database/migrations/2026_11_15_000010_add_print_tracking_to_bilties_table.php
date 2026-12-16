<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bilties', function (Blueprint $table) {
            if (!Schema::hasColumn('bilties', 'print_count')) {
                $table->unsignedInteger('print_count')->default(0)->after('payment_status');
            }
            if (!Schema::hasColumn('bilties', 'printed_at')) {
                $table->timestamp('printed_at')->nullable()->after('print_count');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bilties', function (Blueprint $table) {
            $dropColumns = [];
            if (Schema::hasColumn('bilties', 'printed_at')) {
                $dropColumns[] = 'printed_at';
            }
            if (Schema::hasColumn('bilties', 'print_count')) {
                $dropColumns[] = 'print_count';
            }
            if (!empty($dropColumns)) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
