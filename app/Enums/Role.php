<?php

namespace App\Enums;

enum Role: string
{
    case Employee = 'employee';
    case Agent = 'agent';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Employee => 'Employee',
            self::Agent => 'Support Agent',
            self::Admin => 'Admin',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Employee => 'secondary',
            self::Agent => 'info',
            self::Admin => 'danger',
        };
    }
}
