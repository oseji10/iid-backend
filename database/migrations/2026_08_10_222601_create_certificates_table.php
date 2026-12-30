<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();

            // One certificate per final brief (same investment claim).
            $table->foreignId('final_brief_id')->unique()->constrained('final_briefs')->cascadeOnDelete();

            // "IID No." at the top of the form, e.g. "C.124405-15607.12"
            $table->string('iid_no')->nullable();

            $table->date('date_of_issue')->nullable();

            // "Address and Location" as printed on the certificate — defaults to the
            // company's address in the UI, but kept editable/overridable here since
            // the certificate wording can differ slightly (e.g. includes the state).
            $table->text('address_and_location')->nullable();

            // Financing breakdown percentages (below the asset cost-centre table)
            $table->decimal('nigerian_equity_percent', 6, 2)->nullable();
            $table->decimal('foreign_equity_percent', 6, 2)->nullable();
            $table->decimal('local_loans_percent', 6, 2)->nullable();
            $table->decimal('foreign_loans_percent', 6, 2)->nullable();

            // "+Previous Investment up to <year> / Acceptance Reference... / was N... "
            $table->string('previous_investment_year')->nullable();
            $table->string('previous_acceptance_reference')->nullable();
            $table->decimal('previous_investment_amount', 18, 2)->nullable();

            // "Total Investments to date" — editable rather than purely computed,
            // since the office may want to adjust it, but the frontend suggests
            // previous_investment_amount + the final brief's amount_recommended.
            $table->decimal('total_investment_to_date', 18, 2)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};