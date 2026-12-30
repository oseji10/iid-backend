<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_schedules', function (Blueprint $table) {
            $table->id();

            // One asset schedule per final brief (same company + claim year).
            $table->foreignId('final_brief_id')->unique()->constrained('final_briefs')->cascadeOnDelete();

            $table->date('date_of_inspection')->nullable();
            $table->string('nice_no')->nullable();

            // "Period" on the sample form reads like a date range (e.g. Jan-Dec).
            $table->date('period_from')->nullable();
            $table->date('period_to')->nullable();

            $table->text('nature_of_business')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_schedules');
    }
};