<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasApiTokens, HasFactory, Notifiable;

    // Slugs of the two built-in roles. The rest live in the roles table.
    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER = 'user';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function roleRecord()
    {
        return $this->belongsTo(Role::class, 'role', 'slug');
    }

    /** What this person may do, from their role. */
    public function permissions(): array
    {
        return $this->roleRecord?->grantedPermissions() ?? [];
    }

    /** Administrators give any role; others only roles with no more access than their own. */
    public function canAssign(Role $role): bool
    {
        return $this->isAdmin()
            || ($role->slug !== self::ROLE_ADMIN && ! array_diff($role->grantedPermissions(), $this->permissions()));
    }

    /** The account named in .env, see config/super_admin.php. */
    public function isSuperAdmin(): bool
    {
        $email = config('super_admin.email');

        return $email && $this->isAdmin() && strcasecmp($this->email, $email) === 0;
    }

    // Required by JWTSubject
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    // Embeds the role directly in the token payload
    public function getJWTCustomClaims()
    {
        return [
            'role' => $this->role,
        ];
    }
}