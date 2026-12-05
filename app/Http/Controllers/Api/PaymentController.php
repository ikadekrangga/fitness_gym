<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\CancelPaymentRequest;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Customer;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    /** Also served at GET /payments/history (used by the Riwayat Transaksi page). */
    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(
            PaymentResource::collection($this->payments->paginate($this->filters($request), $this->perPage($request))),
            'Riwayat transaksi.',
        );
    }

    public function summary(Request $request): JsonResponse
    {
        return ApiResponse::success($this->payments->summary($this->filters($request)), 'Ringkasan transaksi.');
    }

    /** "Unduh Laporan": CSV of the filtered transactions, one row per item. */
    public function export(Request $request): StreamedResponse
    {
        $payments = $this->payments->forExport($this->filters($request));

        return response()->streamDownload(function () use ($payments) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['No. Faktur', 'Waktu', 'Pelanggan', 'Produk', 'Jumlah', 'Harga', 'Diskon', 'Subtotal', 'Metode', 'Status', 'Kasir']);
            foreach ($payments as $payment) {
                foreach ($payment->items as $item) {
                    fputcsv($out, [
                        $payment->invoice_number,
                        $payment->paid_at?->format('Y-m-d H:i'),
                        $payment->customer?->name,
                        $item->product?->name,
                        $item->quantity,
                        $item->price,
                        $item->discount_amount,
                        $item->subtotal,
                        $payment->method->value,
                        $payment->status->value,
                        $payment->cashier?->name,
                    ]);
                }
            }
            fclose($out);
        }, 'laporan-transaksi-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function filters(Request $request): array
    {
        $filters = $request->validate([
            // `filter` is the legacy name of `period`.
            'period' => ['nullable', Rule::in(['today', 'week', 'month', 'custom'])],
            'filter' => ['nullable', Rule::in(['', 'all', 'today', 'week', 'month', 'custom'])],
            'date_from' => ['nullable', 'date', 'required_if:period,custom'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(PaymentStatus::class)],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'customer_id' => ['nullable', 'integer'],
        ]);
        $filters['period'] ??= $filters['filter'] ?? null;

        return $filters;
    }

    public function show(Payment $payment): JsonResponse
    {
        return ApiResponse::success(PaymentResource::make($payment->load(['customer', 'items.product', 'items.voucherClaim.voucher', 'cashier'])));
    }

    public function store(StorePaymentRequest $request): JsonResponse
    {
        $payment = $this->payments->checkout(
            customer: Customer::findOrFail($request->validated('customer_id')),
            items: $request->validated('items'),
            method: PaymentMethod::from($request->validated('payment_method')),
            cashier: $request->user(),
        );

        return ApiResponse::created(PaymentResource::make($payment), 'Pembayaran berhasil.');
    }

    /** POST /payments/{payment}/cancel, and legacy POST /payments/cancel with payment_id in the body. */
    public function cancel(CancelPaymentRequest $request, ?Payment $payment = null): JsonResponse
    {
        $payment ??= Payment::findOrFail($request->validated('payment_id'));

        return ApiResponse::success(
            PaymentResource::make($this->payments->cancel($payment, $request->user(), $request->validated('reason'))),
            'Transaksi dibatalkan.',
        );
    }

    public function todayRevenue(): JsonResponse
    {
        return ApiResponse::success($this->payments->revenueOn(today()), 'Pendapatan hari ini.');
    }
}
