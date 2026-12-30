<?php

/*
| The account that `php artisan db:seed --class=SuperAdminSeeder` creates. Set it
| in .env. Other administrators cannot edit, demote or delete it.
*/

return [
    'name' => env('SUPER_ADMIN_NAME') ?: 'Super Admin',
    'email' => env('SUPER_ADMIN_EMAIL'),
    'password' => env('SUPER_ADMIN_PASSWORD'),

    // Password for the sample users from DemoDataSeeder. Leave empty to skip them.
    'demo_password' => env('DEMO_USER_PASSWORD'),
];
