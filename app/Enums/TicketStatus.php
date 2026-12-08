<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In Progress',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
        };
    }

    /** Bootstrap contextual colour used for badges. */
    public function badge(): string
    {
        return match ($this) {
            self::Open => 'primary',
            self::InProgress => 'warning',
            self::Resolved => 'success',
            self::Closed => 'secondary',
        };
    }

    /** Statuses that still need work from the support team. */
    public function isActive(): bool
    {
        return in_array($this, [self::Open, self::InProgress], true);
    }

    /** @return list<self> */
    public static function active(): array
    {
        return [self::Open, self::InProgress];
    }
}
