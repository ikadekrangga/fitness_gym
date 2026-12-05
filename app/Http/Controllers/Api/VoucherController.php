<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Voucher\VoucherRequest;
use App\Http\Resources\VoucherClaimResource;
use App\Http\Resources\VoucherResource;
use App\Models\Voucher;
use App\Services\VoucherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function __construct(private readonly VoucherService $vouchers) {}

    public function index(Request $request): JsonResponse
    {
        $page = Voucher::query()->with('product')->latest()->paginate($this->perPage($request));

        return ApiResponse::success(VoucherResource::collection($page), 'Daftar voucher.');
    }

    public function show(Voucher $voucher): JsonResponse
    {
        return ApiResponse::success(VoucherResource::make($voucher->load('product')));
    }

    /** Claims of one voucher, so the cashier can see who holds it. */
    public function claims(Request $request, Voucher $voucher): JsonResponse
    {
        $page = $voucher->claims()->with('customer')->latest('claimed_at')->paginate($this->perPage($request));

        return ApiResponse::success(VoucherClaimResource::collection($page), 'Klaim voucher.');
    }

    public function store(VoucherRequest $request): JsonResponse
    {
        return ApiResponse::created(VoucherResource::make($this->vouchers->create($request->validated(), $request->user())), 'Voucher dibuat.');
    }

    public function update(VoucherRequest $request, Voucher $voucher): JsonResponse
    {
        return ApiResponse::success(VoucherResource::make($this->vouchers->update($voucher, $request->validated())), 'Voucher diperbarui.');
    }

    public function destroy(Voucher $voucher): JsonResponse
    {
        $this->vouchers->delete($voucher);

        return ApiResponse::success(null, 'Voucher dihapus.');
    }
}
