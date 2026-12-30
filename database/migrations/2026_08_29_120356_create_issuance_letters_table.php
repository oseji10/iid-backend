<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issuance_letters', function (Blueprint $table) {
            $table->id();

            // One issuance letter per final brief/certificate.
            $table->foreignId('final_brief_id')->unique()->constrained('final_briefs')->cascadeOnDelete();

            // e.g. "IID/1/AH. 1473/I/107" — this office's own outgoing
            // letter reference (distinct from the certificate's acceptance
            // reference, though it commonly embeds the same file number).
            $table->string('letter_reference')->nullable();

            $table->date('letter_date')->nullable();

            // Optional secondary recipient (e.g. the company's tax
            // consultant/accountant) copied on the letter.
            $table->string('cc_name')->nullable();
            $table->text('cc_address')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issuance_letters');
    }
};