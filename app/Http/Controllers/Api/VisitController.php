<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\VisitResource;
use App\Models\Visit;
use App\Services\VisitService;
use Illuminate\Http\JsonResponse;

class VisitController extends Controller
{
    public function __construct(private readonly VisitService $visits) {}

    public function today(): JsonResponse
    {
        return ApiResponse::success(VisitResource::collection($this->visits->today()), 'Kunjungan hari ini.');
    }

    public function todayCount(): JsonResponse
    {
        return ApiResponse::success($this->visits->todayCount(), 'Jumlah kunjungan hari ini.');
    }

    public function checkOut(Visit $visit): JsonResponse
    {
        return ApiResponse::success(VisitResource::make($this->visits->checkOut($visit)), 'Check-out berhasil.');
    }
}
