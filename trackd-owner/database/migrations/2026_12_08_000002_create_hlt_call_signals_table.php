<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hlt_call_signals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('call_id')->constrained('hlt_calls')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->enum('signal_type', ['offer', 'answer', 'ice_candidate', 'renegotiate']);
            $table->json('payload');
            $table->timestamps();
            $table->index(['call_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hlt_call_signals');
    }
};
