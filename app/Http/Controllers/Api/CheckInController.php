<?php

namespace App\Http\Controllers\Api;

use App\Enums\CheckInAction;
use App\Enums\PaymentMethod;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckIn\CheckInRequest;
use App\Http\Resources\MembershipResource;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\VisitResource;
use App\Models\Customer;
use App\Services\CheckInService;
use Illuminate\Http\JsonResponse;

class CheckInController extends Controller
{
    public function __invoke(CheckInRequest $request, CheckInService $checkIns): JsonResponse
    {
        $result = $checkIns->checkIn(
            customer: Customer::findOrFail($request->validated('customer_id')),
            action: CheckInAction::from($request->validated('action')),
            staff: $request->user(),
            productId: $request->validated('product_id'),
            method: $request->filled('payment_method') ? PaymentMethod::from($request->validated('payment_method')) : null,
            voucherCode: $request->validated('voucher_code'),
        );

        return ApiResponse::success([
            'visit' => VisitResource::make($result['visit'])->resolve(),
            'membership' => MembershipResource::make($result['membership'])->resolve(),
            'payment' => $result['payment'] ? PaymentResource::make($result['payment'])->resolve() : null,
        ], 'Check-in berhasil.');
    }
}
