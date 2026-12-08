<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'department',
        'is_active',
    ];

    /**
     * Default attribute values (mirrors the database defaults).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'employee',
        'is_active' => true,
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    // ---------------------------------------------------------------
    // Role helpers
    // ---------------------------------------------------------------

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isAgent(): bool
    {
        return $this->role === Role::Agent;
    }

    public function isEmployee(): bool
    {
        return $this->role === Role::Employee;
    }

    /** Admins and support agents (anyone who works on tickets). */
    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->isAgent();
    }

    // ---------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------

    /** Tickets this user has raised. */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'created_by');
    }

    /** Tickets assigned to this user (support agents). */
    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assigned_to');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    // ---------------------------------------------------------------
    // Scopes
    // ---------------------------------------------------------------

    /** Active support agents - the people a ticket can be assigned to. */
    public function scopeAssignableAgents(Builder $query): Builder
    {
        return $query->where('role', Role::Agent->value)
            ->where('is_active', true)
            ->orderBy('name');
    }
}
