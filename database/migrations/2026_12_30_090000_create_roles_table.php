<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique(); // users.role holds this
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->json('permissions');
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        // The two roles users already have, with the access they have today
        Role::create([
            'slug' => 'admin',
            'name' => 'Administrator',
            'description' => 'Full access, including users and roles.',
            'permissions' => [],
            'is_system' => true,
        ]);
        Role::create([
            'slug' => 'user',
            'name' => 'Staff',
            'description' => 'Works on companies and claims.',
            'permissions' => array_values(array_diff(Role::allPermissions(), ['users.manage'])),
            'is_system' => true,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
