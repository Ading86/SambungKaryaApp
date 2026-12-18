<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('talent_profiles', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('user_id', 36)->unique();
            $table->string('username')->unique();
            $table->string('display_name');
            $table->string('tagline')->nullable();
            $table->text('bio')->nullable();
            $table->string('category_id', 36)->nullable();
            $table->string('region_id', 36)->nullable();
            $table->json('skills')->nullable();
            $table->unsignedTinyInteger('experience_years')->nullable();
            $table->string('availability', 12)->default('open');
            $table->json('social_links')->nullable();
            $table->timestamp('onboarded_at')->nullable();
            $table->timestamps();
            $table->index(['category_id', 'region_id']);

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('category_id')->references('id')->on('categories')->nullOnDelete();
            $table->foreign('region_id')->references('id')->on('regions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('talent_profiles');
    }
};
