<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;

/**
 * Creates the super admin from .env, or brings the account back in line with it.
 * Run it again after changing SUPER_ADMIN_PASSWORD, or if you are locked out.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $account = config('super_admin');

        $validator = Validator::make($account, [
            'email' => 'required|email',
            'password' => 'required|string|min:8',
        ], [], ['email' => 'SUPER_ADMIN_EMAIL', 'password' => 'SUPER_ADMIN_PASSWORD']);

        if ($validator->fails()) {
            $this->command?->warn('Super admin skipped. Check .env: ' . implode(' ', $validator->errors()->all()));

            return;
        }

        $user = User::updateOrCreate(
            ['email' => $account['email']],
            ['name' => $account['name'], 'password' => $account['password'], 'role' => User::ROLE_ADMIN]
        );

        $this->command?->info(($user->wasRecentlyCreated ? 'Super admin created: ' : 'Super admin updated: ') . $user->email);
    }
}
