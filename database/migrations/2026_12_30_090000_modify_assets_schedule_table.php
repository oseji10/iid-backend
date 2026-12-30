<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_schedule_items', function (Blueprint $table) {
            $table->string('expenditure_type')->nullable()->after('category');
            $table->string('asset_class')->nullable()->after('expenditure_type');
            $table->string('source', 10)->default('Local')->after('asset_class');
        });

        // Keep the local/foreign split already recorded in the old location field
        DB::table('asset_schedule_items')
            ->whereRaw('LOWER(location) LIKE ?', ['%foreign%'])
            ->update(['source' => 'Foreign']);

        // Move old category names to the new ones
        $map = [
            'BUILDING & SITE DEV' => 'Building & Site Development',
            'MACHINERY & EQUIP' => 'Plant, Machinery & Equipment',
            'INSTALLATION' => 'Plant, Machinery & Equipment',
            'MISC. VEHICLES, ETC.' => 'Miscellaneous',
        ];

        foreach ($map as $old => $new) {
            DB::table('asset_schedule_items')->where('category', $old)->update(['category' => $new]);
        }
    }

    public function down(): void
    {
        Schema::table('asset_schedule_items', function (Blueprint $table) {
            $table->dropColumn(['expenditure_type', 'asset_class', 'source']);
        });
    }
};