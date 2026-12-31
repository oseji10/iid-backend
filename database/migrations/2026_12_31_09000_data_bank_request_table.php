<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_bank_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('extract_item_id')->index();
            $table->json('payload'); // the record as it will be saved
            $table->string('status', 10)->default('pending')->index();
            $table->unsignedBigInteger('requested_by');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note')->nullable();
            $table->unsignedBigInteger('item_id')->nullable(); // data bank record created on approval
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_bank_requests');
    }
};