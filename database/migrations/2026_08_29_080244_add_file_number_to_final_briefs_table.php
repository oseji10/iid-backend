<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            // NOTE: this project's companies schema wasn't available when
            // writing this migration — double check column types/uniqueness
            // constraints suit your actual table before running it.

            // Unique per-company file number (e.g. "1473"), used as the
            // middle segment of every acceptance reference this company is
            // issued: C.{applicationNumber}-{fileNumber}.{companySerial}
            $table->string('file_number')->nullable()->unique();

            // Counts how many acceptance references/certificates this
            // company has been issued in total — the trailing segment of
            // the reference (the "45" in C.125734-1473.45). Incremented
            // every time a new reference is generated for this company.
            $table->unsignedInteger('certificate_serial_counter')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['file_number', 'certificate_serial_counter']);
        });
    }
};