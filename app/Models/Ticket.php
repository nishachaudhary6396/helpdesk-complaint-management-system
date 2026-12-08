<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'subject',
        'description',
        'category_id',
        'priority',
        'status',
        'created_by',
        'assigned_to',
        'resolved_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Human friendly reference such as HD-000042, derived from the primary key.
        static::created(function (Ticket $ticket) {
            if (! $ticket->ticket_number) {
                $ticket->forceFill([
                    'ticket_number' => 'HD-'.str_pad((string) $ticket->id, 6, '0', STR_PAD_LEFT),
                ])->saveQuietly();
            }
        });
    }

    // ---------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class)->oldest();
    }

    public function activities(): HasMany
    {
        return $this->hasMany(TicketActivity::class)->latest('id');
    }

    // ---------------------------------------------------------------
    // Scopes
    // ---------------------------------------------------------------

    /** Employees only ever see their own tickets; staff see everything. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isStaff() ? $query : $query->where('created_by', $user->id);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', array_map(fn ($s) => $s->value, TicketStatus::active()));
    }

    /** Highest priority first (portable across MySQL and SQLite). */
    public function scopeOrderByPriority(Builder $query): Builder
    {
        return $query->orderByRaw(
            "CASE priority WHEN 'urgent' THEN 4 WHEN 'high' THEN 3 WHEN 'medium' THEN 2 ELSE 1 END DESC"
        );
    }

    /**
     * Apply the search / filter form from the ticket list.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters, User $user): Builder
    {
        return $query
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $q->where(function (Builder $q) use ($term) {
                    $q->where('subject', 'like', "%{$term}%")
                        ->orWhere('ticket_number', 'like', "%{$term}%");
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $q, string $v) => $q->where('status', $v))
            ->when($filters['priority'] ?? null, fn (Builder $q, string $v) => $q->where('priority', $v))
            ->when($filters['category_id'] ?? null, fn (Builder $q, $v) => $q->where('category_id', $v))
            ->when($user->isStaff() ? ($filters['assigned'] ?? null) : null, function (Builder $q, string $v) use ($user) {
                match (true) {
                    $v === 'me' => $q->where('assigned_to', $user->id),
                    $v === 'unassigned' => $q->whereNull('assigned_to'),
                    ctype_digit($v) => $q->where('assigned_to', (int) $v),
                    default => null,
                };
            });
    }

    // ---------------------------------------------------------------
    // Behaviour
    // ---------------------------------------------------------------

    /** Change status and keep the resolved / closed timestamps consistent. */
    public function applyStatus(TicketStatus $status): void
    {
        $this->status = $status;

        match ($status) {
            TicketStatus::Open, TicketStatus::InProgress => $this->fill(['resolved_at' => null, 'closed_at' => null]),
            TicketStatus::Resolved => $this->fill(['resolved_at' => now(), 'closed_at' => null]),
            TicketStatus::Closed => $this->fill(['resolved_at' => $this->resolved_at ?? now(), 'closed_at' => now()]),
        };
    }

    /** Append an entry to the ticket's audit trail. */
    public function logActivity(User $user, string $action, string $description): TicketActivity
    {
        return $this->activities()->create([
            'user_id' => $user->id,
            'action' => $action,
            'description' => $description,
        ]);
    }
}
