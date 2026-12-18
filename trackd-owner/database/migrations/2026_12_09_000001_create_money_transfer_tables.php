<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mtf_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('country', 60)->default('Nigeria');
            $table->string('country_code', 5)->default('NG');
            $table->string('currency', 10)->default('NGN');
            $table->string('recipient_name', 120);
            $table->string('bank_name', 120);
            $table->string('bank_code', 30)->nullable();
            $table->string('account_number', 40);
            $table->string('sort_code', 30)->nullable();
            $table->string('nickname', 60)->nullable();
            $table->boolean('is_trusted')->default(false);
            $table->timestamps();
        });

        Schema::create('mtf_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recipient_id')->nullable()->constrained('mtf_recipients')->nullOnDelete();
            $table->json('recipient_snapshot');
            $table->enum('corridor', ['local', 'international'])->default('local');
            $table->enum('payment_method', ['wallet', 'card', 'other'])->default('wallet');
            $table->string('gateway', 30)->default('wallet');
            $table->string('gateway_reference', 120)->nullable();
            $table->string('source_currency', 10)->default('NGN');
            $table->string('target_currency', 10)->default('NGN');
            $table->decimal('amount', 14, 2);
            $table->decimal('fee', 14, 2)->default(0);
            $table->decimal('fx_margin', 14, 2)->default(0);
            $table->decimal('exchange_rate', 14, 6)->default(1);
            $table->decimal('total_paid', 14, 2);
            $table->decimal('receive_amount', 14, 2);
            $table->enum('status', ['initiated', 'processing', 'completed', 'failed'])->default('initiated');
            $table->json('tracking_steps')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('mtf_user_pins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('pin_hash');
            $table->timestamps();
        });

        Schema::create('mtf_notification_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('transfer_success')->default(true);
            $table->boolean('exchange_rate_updates')->default(true);
            $table->boolean('transfer_alerts')->default(true);
            $table->boolean('security_alerts')->default(true);
            $table->boolean('new_device_login')->default(true);
            $table->boolean('service_updates')->default(true);
            $table->boolean('promotions')->default(false);
            $table->timestamps();
        });

        Schema::create('mtf_exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->string('base_currency', 10);
            $table->string('target_currency', 10);
            $table->decimal('rate', 14, 6);
            $table->decimal('change_percent', 6, 2)->default(0);
            $table->timestamps();
            $table->unique(['base_currency', 'target_currency']);
        });

        $now = now();
        $rates = [
            ['base_currency' => 'USD', 'target_currency' => 'NGN', 'rate' => 1600.00, 'change_percent' => 0.45],
            ['base_currency' => 'GBP', 'target_currency' => 'NGN', 'rate' => 2020.00, 'change_percent' => 0.30],
            ['base_currency' => 'EUR', 'target_currency' => 'NGN', 'rate' => 1740.00, 'change_percent' => -0.15],
            ['base_currency' => 'CAD', 'target_currency' => 'NGN', 'rate' => 1160.00, 'change_percent' => 0.20],
            ['base_currency' => 'AED', 'target_currency' => 'NGN', 'rate' => 435.50, 'change_percent' => 0.10],
            ['base_currency' => 'NGN', 'target_currency' => 'NGN', 'rate' => 1.00, 'change_percent' => 0.00],
        ];
        foreach ($rates as $r) {
            DB::table('mtf_exchange_rates')->insert(array_merge($r, ['created_at' => $now, 'updated_at' => $now]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mtf_exchange_rates');
        Schema::dropIfExists('mtf_notification_settings');
        Schema::dropIfExists('mtf_user_pins');
        Schema::dropIfExists('mtf_transfers');
        Schema::dropIfExists('mtf_recipients');
    }
};
