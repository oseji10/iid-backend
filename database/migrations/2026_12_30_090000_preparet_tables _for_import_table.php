<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Most workbook rows have no category. The column keeps its existing type
        $category = DB::selectOne("SHOW COLUMNS FROM `items` WHERE Field = 'categoryId'");
        DB::statement("ALTER TABLE `items` MODIFY `categoryId` {$category->Type} NULL");

        // Some descriptions are too long for VARCHAR
        $description = DB::selectOne("SHOW COLUMNS FROM `items` WHERE Field = 'description'");

        if (str_starts_with(strtolower($description->Type), 'varchar')) {
            $null = $description->Null === 'YES' ? 'NULL' : 'NOT NULL';
            DB::statement("ALTER TABLE `items` MODIFY `description` TEXT {$null}");
        }
    }

    public function down(): void
    {
        // Not reversed: imported rows with no category or long descriptions would not fit
    }
};