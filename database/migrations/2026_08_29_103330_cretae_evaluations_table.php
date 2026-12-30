<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();

            // e.g. "Yours on page 152 refers" — the free-text intro line
            // referencing whatever prior correspondence this evaluation responds to.
            $table->text('reference_note')->nullable();

            $table->date('evaluation_date')->nullable();

            // Initials/name of the evaluating officer (e.g. "AGABA").
            $table->string('prepared_by')->nullable();

            $table->timestamps();
            $table->foreign('company_id')->references('companyId')->on('companies')->onDelete('cascade');

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluations');
    }
};