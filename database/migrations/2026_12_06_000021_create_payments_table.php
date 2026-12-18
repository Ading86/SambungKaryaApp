<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('collaboration_id', 36);
            $table->string('order_id')->unique();
            $table->string('invoice_no')->unique();
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('platform_fee');
            $table->unsignedBigInteger('talent_net');
            $table->unsignedBigInteger('gross_amount');
            $table->string('status', 20)->default('pending')->index();
            $table->string('snap_token')->nullable();
            $table->string('midtrans_txn_id')->nullable();
            $table->string('payment_type', 40)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('raw_notification')->nullable();
            $table->timestamps();

            $table->foreign('collaboration_id')->references('id')->on('collaborations')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
