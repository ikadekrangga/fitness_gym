<?php

namespace App\Http\Controllers\Api\Portal;

use App\Enums\ProductType;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\UpdateProfileRequest;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\MembershipResource;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\ProductResource;
use App\Http\Resources\VisitResource;
use App\Http\Resources\VoucherClaimResource;
use App\Http\Resources\VoucherResource;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Voucher;
use App\Services\MembershipService;
use App\Services\VoucherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Member portal. Every query is scoped to the signed-in customer, so no
 * endpoint accepts a customer id (no way to read someone else's data).
 */
class PortalController extends Controller
{
    public function profile(Request $request): JsonResponse
    {
        return ApiResponse::success(CustomerResource::make($this->customer($request)->load('activeMembership.product')));
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $customer = $this->customer($request);
        $data = $request->validated();

        DB::transaction(function () use ($request, $customer, $data) {
            $customer->update($data);
            $request->user()->update(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone']]);
        });

        return ApiResponse::success(CustomerResource::make($customer), 'Profil diperbarui.');
    }

    public function membership(Request $request, MembershipService $memberships): JsonResponse
    {
        $customer = $this->customer($request);

        return ApiResponse::success([
            'current' => ($active = $memberships->activeFor($customer)) ? MembershipResource::make($active->load('product'))->resolve() : null,
            'covered_until' => $memberships->coveredUntil($customer),
            'history' => MembershipResource::collection($customer->memberships()->with('product')->latest('start_date')->limit(20)->get())->resolve(),
        ]);
    }

    /** Membership packages shown in the "Perpanjang Keanggotaan" dialog. */
    public function packages(): JsonResponse
    {
        $packages = Product::query()->active()->where('type', ProductType::Membership)->orderBy('duration')->get();

        return ApiResponse::success(ProductResource::collection($packages), 'Paket membership.');
    }

    public function visits(Request $request): JsonResponse
    {
        $page = $this->customer($request)->visits()->with(['membership.product', 'recorder'])->latest('check_in_time')->paginate($this->perPage($request));

        return ApiResponse::success(VisitResource::collection($page), 'Riwayat kunjungan.');
    }

    public function payments(Request $request): JsonResponse
    {
        $page = $this->customer($request)->payments()->with('items.product')->latest('paid_at')->paginate($this->perPage($request));

        return ApiResponse::success(PaymentResource::collection($page), 'Riwayat transaksi.');
    }

    public function vouchers(Request $request, VoucherService $vouchers): JsonResponse
    {
        return ApiResponse::success(VoucherResource::collection($vouchers->listForCustomer($this->customer($request))), 'Promo & voucher.');
    }

    public function claim(Request $request, Voucher $voucher, VoucherService $vouchers): JsonResponse
    {
        $claim = $vouchers->claim($voucher, $this->customer($request));

        return ApiResponse::created(VoucherClaimResource::make($claim->load('voucher')), 'Voucher berhasil diklaim.');
    }

    public function claims(Request $request): JsonResponse
    {
        $claims = $this->customer($request)->voucherClaims()->with('voucher.product')->latest('claimed_at')->get();

        return ApiResponse::success(VoucherClaimResource::collection($claims), 'Voucher saya.');
    }

    private function customer(Request $request): Customer
    {
        $customer = $request->user()->customer;

        abort_if($customer === null, 403, 'Akun ini belum terhubung dengan data pelanggan.');

        return $customer;
    }
}
