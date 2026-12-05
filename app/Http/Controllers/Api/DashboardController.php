<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Staff see operational numbers; revenue figures are admin-only. */
    public function __invoke(Request $request, DashboardService $dashboard): JsonResponse
    {
        return ApiResponse::success($dashboard->summary($request->user()->isAdmin()), 'Ringkasan dasbor.');
    }
}
