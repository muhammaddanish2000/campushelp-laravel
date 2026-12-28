<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketComment extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Mass Assignable Attributes
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'body',
    ];

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'is_internal' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Eloquent Relationships
    |--------------------------------------------------------------------------
    */

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class)
            ->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopePublicComments(
        Builder $query
    ): Builder {
        return $query->where(
            'is_internal',
            false
        );
    }

    public function scopeInternalNotes(
        Builder $query
    ): Builder {
        return $query->where(
            'is_internal',
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Comment Visibility Helpers
    |--------------------------------------------------------------------------
    */

    public function isInternal(): bool
    {
        return (bool) $this->is_internal;
    }

    public function isPublic(): bool
    {
        return ! $this->isInternal();
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->isInternal()
            ? 'Internal ICT Note'
            : 'Public Comment';
    }
}
