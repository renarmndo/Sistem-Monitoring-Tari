<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    protected function perPage(Request $request, int $default = 10): int
    {
        $requested = (int) $request->query('per_page', $default);

        return in_array($requested, [10, 25, 50], true) ? $requested : $default;
    }
}
