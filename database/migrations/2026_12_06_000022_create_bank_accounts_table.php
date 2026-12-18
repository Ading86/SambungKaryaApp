<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('talent_profile_id', 36);
            $table->string('provider', 40);
            $table->string('account_name');
            $table->text('account_number');
            $table->boolean('is_default')->default(true);
            $table->timestamps();

            $table->foreign('talent_profile_id')->references('id')->on('talent_profiles')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
    }
};
