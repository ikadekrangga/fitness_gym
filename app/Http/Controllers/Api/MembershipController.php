<?php

namespace App\Http\Controllers\Api;

use App\Enums\MembershipStatus;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\MembershipResource;
use App\Models\Customer;
use App\Models\Membership;
use App\Services\MembershipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Memberships are created only through check-in (payment + period).
 * There is intentionally no endpoint that creates a membership without a payment.
 */
class MembershipController extends Controller
{
    public function __construct(private readonly MembershipService $memberships) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(MembershipStatus::class)],
            'customer_id' => ['nullable', 'integer'],
            'expiring_within_days' => ['nullable', 'integer', 'min:1', 'max:90'],
        ]);

        return ApiResponse::success(
            MembershipResource::collection($this->memberships->paginate($filters, $this->perPage($request))),
            'Daftar membership.',
        );
    }

    /** GET /memberships/active?customer_id= : the membership granting access now. */
    public function active(Request $request): JsonResponse
    {
        $request->validate(['customer_id' => ['required', 'integer']]);

        $membership = $this->memberships->activeFor(Customer::findOrFail($request->integer('customer_id')));

        if (! $membership) {
            return ApiResponse::error('Pelanggan tidak memiliki membership aktif.', 404);
        }

        return ApiResponse::success(MembershipResource::make($membership->load('product')));
    }

    public function cancel(Membership $membership): JsonResponse
    {
        return ApiResponse::success(MembershipResource::make($this->memberships->cancel($membership)), 'Membership dibatalkan.');
    }
}
