<?php

namespace App\Enums;

enum Grade: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';
    case D = 'D';

    public function label(): string
    {
        return match ($this) {
            self::A => 'Sangat Baik',
            self::B => 'Baik',
            self::C => 'Cukup',
            self::D => 'Perlu Bimbingan',
        };
    }

    public static function fromScore(?float $score): ?self
    {
        if ($score === null) {
            return null;
        }

        return match (true) {
            $score >= 85 => self::A,
            $score >= 75 => self::B,
            $score >= 60 => self::C,
            default => self::D,
        };
    }
}
