<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('smart_alert_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->decimal('threshold_amount', 15, 2)->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        Schema::create('smart_alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('smart_alert_rule_id')->constrained('smart_alert_rules')->cascadeOnDelete();
            $table->string('fingerprint', 191);
            $table->string('title', 180);
            $table->text('message');
            $table->string('severity', 20)->default('warning');
            $table->string('action_url', 500)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'fingerprint']);
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('smart_alerts');
        Schema::dropIfExists('smart_alert_rules');
    }
};
