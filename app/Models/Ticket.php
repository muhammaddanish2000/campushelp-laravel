<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ticket extends Model
{
    use HasFactory, SoftDeletes;

    /*
    |--------------------------------------------------------------------------
    | Ticket Priorities
    |--------------------------------------------------------------------------
    */

    public const PRIORITY_LOW = 'low';

    public const PRIORITY_MEDIUM = 'medium';

    public const PRIORITY_HIGH = 'high';

    public const PRIORITY_CRITICAL = 'critical';

    public const PRIORITIES = [
        self::PRIORITY_LOW,
        self::PRIORITY_MEDIUM,
        self::PRIORITY_HIGH,
        self::PRIORITY_CRITICAL,
    ];

    /*
    |--------------------------------------------------------------------------
    | Ticket Statuses
    |--------------------------------------------------------------------------
    */

    public const STATUS_NEW = 'new';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_PENDING = 'pending';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_REOPENED = 'reopened';

    public const STATUSES = [
        self::STATUS_NEW,
        self::STATUS_IN_PROGRESS,
        self::STATUS_PENDING,
        self::STATUS_RESOLVED,
        self::STATUS_CLOSED,
        self::STATUS_REOPENED,
    ];

    public const OPEN_STATUSES = [
        self::STATUS_NEW,
        self::STATUS_IN_PROGRESS,
        self::STATUS_PENDING,
        self::STATUS_REOPENED,
    ];

    /*
    |--------------------------------------------------------------------------
    | Ticket Categories
    |--------------------------------------------------------------------------
    */

    public const CATEGORIES = [
        'network',
        'account_access',
        'application',
        'hardware',
        'software',
        'cybersecurity',
        'email',
        'database',
        'other',
    ];

    /*
    |--------------------------------------------------------------------------
    | Mass Assignable Attributes
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'subject',
        'description',
        'category',
        'priority',
    ];

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'first_response_due_at' => 'datetime',
            'first_response_breached_at' => 'datetime',
            'resolution_breached_at' => 'datetime',
            'sla_due_at' => 'datetime',
            'first_response_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Eloquent Relationships
    |--------------------------------------------------------------------------
    */

    public function requester(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'requester_id'
        );
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'assigned_to'
        );
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    public function escalations(): HasMany
    {
        return $this->hasMany(TicketEscalation::class)
            ->orderBy('level');
    }
        
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn(
            'status',
            self::OPEN_STATUSES
        );
    }

    public function scopeResolved(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_RESOLVED
        );
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query
            ->whereNull('deleted_at')
            ->whereNotNull('sla_due_at')
            ->where('sla_due_at', '<', now())
            ->whereIn('status', self::OPEN_STATUSES);
    }

    public function scopeAssignedTo(
        Builder $query,
        int $userId
    ): Builder {
        return $query->where(
            'assigned_to',
            $userId
        );
    }

    public function scopeRequestedBy(
        Builder $query,
        int $userId
    ): Builder {
        return $query->where(
            'requester_id',
            $userId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ticket Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isOpen(): bool
    {
        return in_array(
            $this->status,
            self::OPEN_STATUSES,
            true
        );
    }

    public function isResolved(): bool
    {
        return $this->status === self::STATUS_RESOLVED;
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function isOverdue(): bool
    {
        if (
            $this->trashed()
            || ! $this->sla_due_at
            || ! $this->isOpen()
        ) {
            return false;
        }

        return $this->sla_due_at->isPast();
    }

    public function isAssigned(): bool
    {
        return $this->assigned_to !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | Display Helpers
    |--------------------------------------------------------------------------
    */

    public function getStatusLabelAttribute(): string
    {
        return ucwords(
            str_replace('_', ' ', $this->status)
        );
    }

    public function getPriorityLabelAttribute(): string
    {
        return ucfirst($this->priority);
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'network' => 'Network & Connectivity',
            'account_access' => 'Account & Access',
            'application' => 'Application Support',
            'hardware' => 'Hardware',
            'software' => 'Software',
            'cybersecurity' => 'Cybersecurity',
            'email' => 'Email Services',
            'database' => 'Database',
            default => 'Other',
        };
    }
}
