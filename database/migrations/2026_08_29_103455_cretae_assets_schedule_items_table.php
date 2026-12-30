<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_schedule_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_schedule_id')->constrained('asset_schedules')->cascadeOnDelete();

            // e.g. "FURNITURE & FITTINGS EXPENDITURE" — a group header printed
            // above a run of related line items. Nullable: consecutive rows
            // with the same category are grouped visually in the PDF: leave
            // blank on continuation rows within the same group.
            $table->string('category')->nullable();

            $table->string('location')->nullable();
            $table->text('description');
            $table->string('year')->nullable();

            $table->decimal('amount_claimed', 18, 2)->default(0);
            $table->decimal('amount_approved', 18, 2)->default(0);
            $table->decimal('disallowance', 18, 2)->default(0);
            $table->text('remark')->nullable();

            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_schedule_items');
    }
};