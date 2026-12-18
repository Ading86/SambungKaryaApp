<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('umkm_profile_id', 36);
            $table->string('category_id', 36);
            $table->string('region_id', 36)->nullable();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description');
            $table->text('expected_output')->nullable();
            $table->unsignedSmallInteger('talent_needed')->default(1);
            $table->unsignedSmallInteger('accepted_count')->default(0);
            $table->unsignedBigInteger('budget_per_talent');
            $table->string('work_mode', 12);
            $table->date('apply_until')->nullable();
            $table->date('deadline')->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_hidden')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('status');
            $table->index('apply_until');
            $table->index('deadline');
            $table->index(['category_id', 'region_id', 'status']);

            $table->foreign('umkm_profile_id')->references('id')->on('umkm_profiles')->cascadeOnDelete();
            $table->foreign('category_id')->references('id')->on('categories')->restrictOnDelete();
            $table->foreign('region_id')->references('id')->on('regions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
