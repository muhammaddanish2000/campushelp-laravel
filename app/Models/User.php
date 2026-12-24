<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /*
    |--------------------------------------------------------------------------
    | User Roles
    |--------------------------------------------------------------------------
    */

    public const ROLE_ADMIN = 'admin';

    public const ROLE_ICT_OFFICER = 'ict_officer';

    public const ROLE_REQUESTER = 'requester';

    /*
    |--------------------------------------------------------------------------
    | Mass Assignable Attributes
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'name',
        'email',
        'password',
        'department',
    ];

    /*
    |--------------------------------------------------------------------------
    | Hidden Attributes
    |--------------------------------------------------------------------------
    */

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Eloquent Relationships
    |--------------------------------------------------------------------------
    */

    public function tickets(): HasMany
    {
        return $this->hasMany(
            Ticket::class,
            'requester_id'
        );
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(
            Ticket::class,
            'assigned_to'
        );
    }

    public function comments(): HasMany
    {
        return $this->hasMany(
            TicketComment::class,
            'user_id'
        );
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(
            ActivityLog::class,
            'user_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Role Management
    |--------------------------------------------------------------------------
    */

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }

    public function isIctOfficer(): bool
    {
        return $this->hasRole(self::ROLE_ICT_OFFICER);
    }

    public function isRequester(): bool
    {
        return $this->hasRole(self::ROLE_REQUESTER);
    }

    public function isStaff(): bool
    {
        return $this->isAdmin()
            || $this->isIctOfficer();
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }
}
