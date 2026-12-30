<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedBigInteger('current_value')->default(0);
            $table->timestamps();
        });

        // Seed the global application-number counter. You said the current
        // application number is 125734 — seeding at 125733 means the NEXT
        // reference generated will be 125734. If 125734 has already been
        // used somewhere outside this system, bump this seed value up
        // before running the migration (or update the row afterwards).
        DB::table('application_sequences')->insert([
            'name' => 'global_application_number',
            'current_value' => 125733,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('application_sequences');
    }
};