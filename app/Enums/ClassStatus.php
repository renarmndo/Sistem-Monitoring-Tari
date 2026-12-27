<?php

namespace App\Enums;

enum ClassStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Dibuka',
            self::Closed => 'Ditutup',
            self::Archived => 'Arsip',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Open => 'success',
            self::Closed, self::Archived => 'neutral',
        };
    }
}
