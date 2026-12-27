<?php

namespace App\Services;

use App\Enums\Grade;

class GradeCalculator
{
    public function fromScore(?float $score): ?Grade
    {
        return Grade::fromScore($score);
    }
}
