<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('evaluation_cost_centres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_year_id')->constrained()->onDelete('cascade');
            $table->string('cost_centre_name');
            $table->decimal('local_content_value', 20, 2)->default(0);
            $table->decimal('foreign_content_value', 20, 2)->default(0);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index('evaluation_year_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('evaluation_cost_centres');
    }
};