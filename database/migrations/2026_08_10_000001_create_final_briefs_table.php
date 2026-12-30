<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('final_briefs', function (Blueprint $table) {
            $table->id();

            // NOTE: adjust the referenced column if your `companies` table's
            // primary key is not `id` (your frontend type uses `companyId`,
            // which may just be an alias/resource key rather than the actual
            // DB column — check your Company migration before running this).
            $table->unsignedBigInteger('company_id')->nullable();

            // Snapshot of company header info at time of brief creation, so a
            // brief still prints correctly even if the company record changes later.
            $table->string('company_name_snapshot')->nullable();
            $table->string('company_address_snapshot')->nullable();

            $table->string('location_of_assets')->nullable();
            $table->string('year_of_claim');

            // References / page numbers (all free-text, mirrors the template)
            $table->string('nice_ref_no')->nullable();
            $table->string('nice_ref_page')->nullable();
            $table->string('application_fee_code')->nullable();
            $table->string('application_fee_page')->nullable();
            $table->string('late_notification_fine_code')->nullable();
            $table->string('late_notification_fine_page')->nullable();
            $table->string('collection_fee_code')->nullable();
            $table->string('collection_fee_page')->nullable();
            $table->string('return_summary_page')->nullable();
            $table->string('project_completion_forms_pages')->nullable();
            $table->string('pre_inspection_review_pages')->nullable();
            $table->date('date_of_inspection')->nullable();
            $table->string('inspection_report_pages')->nullable();
            $table->string('evaluation_report_page')->nullable();

            // Funding & amounts
            $table->string('source_of_funding')->nullable();
            $table->decimal('amount_claimed', 18, 2)->default(0);
            $table->decimal('amount_recommended', 18, 2)->default(0);
            $table->string('disallowance')->default('Nil');

            // Sign-off
            $table->string('officer_name')->nullable();
            $table->string('officer_designation')->nullable();
            $table->date('officer_signature_date')->nullable();

            $table->enum('status', ['draft', 'finalized'])->default('draft');

            $table->timestamps();

             $table->foreign('company_id')->references('companyId')->on('companies')->onDelete('cascade');
             
            $table->index(['year_of_claim']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('final_briefs');
    }
};