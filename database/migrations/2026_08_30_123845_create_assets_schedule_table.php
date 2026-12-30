<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 2026_08_29_103420 now creates this table in its final form. Databases
        // that ran the older version of it already have this migration recorded.
        if (Schema::hasTable('asset_schedules')) {
            return;
        }

        Schema::create('asset_schedules', function (Blueprint $table) {
            $table->id();

            // Asset Schedule is the FIRST step in the workflow (Asset
            // Schedule -> Evaluation -> Final Brief -> Certificate/
            // Issuance Letter), captured before a Final Brief exists for
            // the year — so it's scoped to company + year, not to a
            // final_brief_id. One schedule per company per claim year.
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('year_of_claim');

            $table->date('date_of_inspection')->nullable();
            $table->string('nice_no')->nullable();

            // "Period" on the sample form reads like a date range (e.g. Jan-Dec).
            $table->date('period_from')->nullable();
            $table->date('period_to')->nullable();

            $table->text('nature_of_business')->nullable();

            $table->timestamps();

            // $table->unique(['company_id', 'year_of_claim']);
            $table->foreign('company_id')->references('companyId')->on('companies')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_schedules');
    }
};