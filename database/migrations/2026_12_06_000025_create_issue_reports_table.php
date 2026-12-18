<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issue_reports', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('collaboration_id', 36);
            $table->string('reporter_id', 36);
            $table->string('reason');
            $table->text('detail')->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->text('resolution_note')->nullable();
            $table->string('handled_by', 36)->nullable();
            $table->timestamps();

            $table->foreign('collaboration_id')->references('id')->on('collaborations')->cascadeOnDelete();
            $table->foreign('reporter_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('handled_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issue_reports');
    }
};
