<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_portfolio_items', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('application_id', 36);
            $table->string('portfolio_item_id', 36);
            $table->unique(['application_id', 'portfolio_item_id'], 'app_portfolio_unique');

            $table->foreign('application_id')->references('id')->on('applications')->cascadeOnDelete();
            $table->foreign('portfolio_item_id')->references('id')->on('portfolio_items')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_portfolio_items');
    }
};
