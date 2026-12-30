<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('final_briefs', function (Blueprint $table) {
            // Disallowance is now COMPUTED (amount_claimed - amount_recommended)
            // rather than free text — the old `disallowance` column was a
            // string defaulting to 'Nil'.
            $table->decimal('disallowance_amount', 18, 2)->default(0)->after('disallowance');

            // Reason for the disallowance — only relevant/shown when
            // disallowance_amount is non-zero.
            $table->text('disallowance_comment')->nullable()->after('disallowance_amount');

            // Transfers between cost centres.
            $table->boolean('has_transfer')->default(false)->after('disallowance_comment');
            $table->text('transfer_comment')->nullable()->after('has_transfer');
        });

        // Backfill disallowance_amount from the existing claimed/recommended
        // values for any briefs that already exist.
        DB::statement('UPDATE final_briefs SET disallowance_amount = GREATEST(amount_claimed - amount_recommended, 0)');

        Schema::table('final_briefs', function (Blueprint $table) {
            // Old free-text disallowance column is superseded by
            // disallowance_amount + disallowance_comment above.
            $table->dropColumn('disallowance');
        });

        // source_of_funding is now a fixed constant ("INTERNALLY GENERATED")
        // rather than free text — see FinalBrief model, which forces this
        // value on every save regardless of what's posted. Column is left
        // as-is (still a string) so no further migration is needed if this
        // rule changes again later; existing rows are normalized here.
        DB::table('final_briefs')->update(['source_of_funding' => 'INTERNALLY GENERATED']);
    }

    public function down(): void
    {
        Schema::table('final_briefs', function (Blueprint $table) {
            $table->string('disallowance')->default('Nil')->after('amount_recommended');
        });

        DB::table('final_briefs')->update(['disallowance' => 'Nil']);

        Schema::table('final_briefs', function (Blueprint $table) {
            $table->dropColumn(['disallowance_amount', 'disallowance_comment', 'has_transfer', 'transfer_comment']);
        });
    }
};