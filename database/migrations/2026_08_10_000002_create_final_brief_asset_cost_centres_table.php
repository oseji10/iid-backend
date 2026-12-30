<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('final_brief_asset_cost_centres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('final_brief_id')->constrained('final_briefs')->cascadeOnDelete();

            // e.g. "BUILDING & SITE DEV.", "MACHINERY & EQUIP INSTALLATION",
            // "MISC. VEHICLES, ETC" — kept free-text so rows can be added/removed.
            $table->string('cost_centre_name');
            $table->decimal('local_content_value', 18, 2)->default(0);
            $table->decimal('foreign_content_value', 18, 2)->default(0);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('final_brief_asset_cost_centres');
    }
};