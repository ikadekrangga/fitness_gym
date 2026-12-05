<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /** Page size from ?per_page=, clamped to config('gym.pagination'). */
    protected function perPage(Request $request): int
    {
        $default = config('gym.pagination.default');
        $max = config('gym.pagination.max');

        return max(1, min($max, (int) $request->integer('per_page', $default)));
    }
}
