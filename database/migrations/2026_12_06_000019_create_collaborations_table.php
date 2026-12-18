<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collaborations', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('project_id', 36);
            $table->string('application_id', 36)->unique();
            $table->string('talent_profile_id', 36);
            $table->string('status', 24)->default('awaiting_payment')->index();
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('platform_fee');
            $table->unsignedBigInteger('talent_net');
            $table->unsignedTinyInteger('revision_count')->default(0);
            $table->timestamp('payment_due_at')->nullable()->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('auto_confirm_at')->nullable()->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('application_id')->references('id')->on('applications')->cascadeOnDelete();
            $table->foreign('talent_profile_id')->references('id')->on('talent_profiles')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collaborations');
    }
};
