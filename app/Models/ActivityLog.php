<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Model Configuration
    |--------------------------------------------------------------------------
    */

    protected $table = 'activity_logs';

    public $timestamps = false;

    /*
    |--------------------------------------------------------------------------
    | Activity Types
    |--------------------------------------------------------------------------
    */

    public const USER_LOGIN = 'user_login';

    public const USER_LOGOUT = 'user_logout';

    public const TICKET_CREATED = 'ticket_created';

    public const TICKET_ASSIGNED = 'ticket_assigned';

    public const STATUS_UPDATED = 'status_updated';

    public const PRIORITY_UPDATED = 'priority_updated';

    public const COMMENT_ADDED = 'comment_added';

    public const INTERNAL_NOTE_ADDED = 'internal_note_added';

    public const TICKET_RESOLVED = 'ticket_resolved';

    public const TICKET_REOPENED = 'ticket_reopened';

    public const TICKET_ARCHIVED = 'ticket_archived';

    public const TICKET_RESTORED = 'ticket_restored';

    /*
    |--------------------------------------------------------------------------
    | Mass Assignable Attributes
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'user_id',
        'ticket_id',
        'action',
        'metadata',
        'created_at',
    ];

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Eloquent Relationships
    |--------------------------------------------------------------------------
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class)
            ->withTrashed();
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForAction(
        Builder $query,
        string $action
    ): Builder {
        return $query->where(
            'action',
            $action
        );
    }

    public function scopeForUser(
        Builder $query,
        int $userId
    ): Builder {
        return $query->where(
            'user_id',
            $userId
        );
    }

    public function scopeForTicket(
        Builder $query,
        int $ticketId
    ): Builder {
        return $query->where(
            'ticket_id',
            $ticketId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Display Helpers
    |--------------------------------------------------------------------------
    */

    public function getActionLabelAttribute(): string
    {
        return ucwords(
            str_replace('_', ' ', $this->action)
        );
    }
}
