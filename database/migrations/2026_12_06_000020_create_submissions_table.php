<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('collaboration_id', 36);
            $table->unsignedTinyInteger('round')->default(1);
            $table->text('note')->nullable();
            $table->string('file_path')->nullable();
            $table->string('link_url')->nullable();
            $table->timestamps();

            $table->foreign('collaboration_id')->references('id')->on('collaborations')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submissions');
    }
};
