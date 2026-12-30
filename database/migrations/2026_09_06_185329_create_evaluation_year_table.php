<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('evaluation_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained()->onDelete('cascade');
            $table->string('year', 9);
            $table->decimal('disallowance_amount', 20, 2)->default(0);
            $table->text('disallowance_comment')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['evaluation_id', 'year']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('evaluation_years');
    }
};