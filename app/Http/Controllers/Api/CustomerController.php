<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\VisitResource;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(private readonly CustomerService $customers) {}

    public function index(Request $request): JsonResponse
    {
        $page = $this->customers->paginate($request->string('search')->trim()->value() ?: null, $this->perPage($request));

        return ApiResponse::success(CustomerResource::collection($page), 'Daftar pelanggan.');
    }

    public function show(Customer $customer): JsonResponse
    {
        return ApiResponse::success(CustomerResource::make($customer->load('activeMembership.product')));
    }

    public function store(CustomerRequest $request): JsonResponse
    {
        return ApiResponse::created(CustomerResource::make($this->customers->create($request->validated())), 'Pelanggan berhasil ditambahkan.');
    }

    public function update(CustomerRequest $request, Customer $customer): JsonResponse
    {
        return ApiResponse::success(CustomerResource::make($this->customers->update($customer, $request->validated())), 'Data pelanggan diperbarui.');
    }

    public function destroy(Customer $customer): JsonResponse
    {
        $this->customers->delete($customer);

        return ApiResponse::success(null, 'Pelanggan dihapus. Riwayat transaksi tetap tersimpan.');
    }

    public function payments(Request $request, Customer $customer): JsonResponse
    {
        $page = $customer->payments()->with('items.product')->latest('paid_at')->paginate($this->perPage($request));

        return ApiResponse::success(PaymentResource::collection($page), 'Riwayat pembayaran pelanggan.');
    }

    public function visits(Request $request, Customer $customer): JsonResponse
    {
        $page = $customer->visits()->with('membership.product')->latest('check_in_time')->paginate($this->perPage($request));

        return ApiResponse::success(VisitResource::collection($page), 'Riwayat kunjungan pelanggan.');
    }
}
