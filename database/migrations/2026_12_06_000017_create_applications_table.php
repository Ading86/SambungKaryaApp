<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('project_id', 36);
            $table->string('talent_profile_id', 36);
            $table->text('message');
            $table->string('status', 20)->default('submitted')->index();
            $table->timestamp('shortlisted_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'talent_profile_id']);

            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('talent_profile_id')->references('id')->on('talent_profiles')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
