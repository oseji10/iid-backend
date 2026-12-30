<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = ['slug', 'name', 'description', 'permissions', 'is_system'];

    protected $casts = [
        'permissions' => 'array',
        'is_system' => 'boolean',
    ];

    // users.role holds the role's slug
    public function users()
    {
        return $this->hasMany(User::class, 'role', 'slug');
    }

    /** Every permission key listed in config/permissions.php. */
    public static function allPermissions(): array
    {
        return collect(config('permissions'))->flatMap(fn ($g) => array_keys($g['permissions']))->values()->all();
    }

    /** Administrators hold everything, including permissions added later. */
    public function grantedPermissions(): array
    {
        return $this->slug === User::ROLE_ADMIN
            ? self::allPermissions()
            : array_values(array_intersect(self::allPermissions(), $this->permissions ?? []));
    }

    /** Drops unknown keys, and adds "view" wherever "manage" or "delete" is ticked. */
    public static function normalise(array $permissions): array
    {
        $views = array_map(fn ($p) => explode('.', $p)[0] . '.view', $permissions);

        return array_values(array_intersect(self::allPermissions(), array_merge($permissions, $views)));
    }
}
