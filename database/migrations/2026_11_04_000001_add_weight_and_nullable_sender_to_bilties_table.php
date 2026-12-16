<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bilties', function (Blueprint $table) {
            if (!Schema::hasColumn('bilties', 'weight')) {
                $table->string('weight', 50)->nullable()->after('item_name');
            }
            if (DB::getDriverName() !== 'sqlite') {
                $table->string('sender_name', 150)->nullable()->default('Lahore Hub')->change();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bilties', function (Blueprint $table) {
            if (Schema::hasColumn('bilties', 'weight')) {
                $table->dropColumn('weight');
            }
            if (DB::getDriverName() !== 'sqlite') {
                $table->string('sender_name', 150)->default('Lahore Hub')->change();
            }
        });
    }
};
