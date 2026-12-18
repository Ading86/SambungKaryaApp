<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payouts', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('collaboration_id', 36)->unique();
            $table->string('talent_profile_id', 36);
            $table->string('bank_account_id', 36)->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('status', 20)->default('queued')->index();
            $table->string('gateway_ref')->nullable();
            $table->string('proof_path')->nullable();
            $table->string('processed_by', 36)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->foreign('collaboration_id')->references('id')->on('collaborations')->restrictOnDelete();
            $table->foreign('talent_profile_id')->references('id')->on('talent_profiles')->restrictOnDelete();
            $table->foreign('bank_account_id')->references('id')->on('bank_accounts')->nullOnDelete();
            $table->foreign('processed_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payouts');
    }
};
