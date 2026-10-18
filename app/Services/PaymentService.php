<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\PaymentItem;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * CREATE PAYMENT
     */
    public function createPayment($customer, $product, $paymentMethod)
    {
        return DB::transaction(function () use (
            $customer,
            $product,
            $paymentMethod
        ) {

            /**
             * GENERATE INVOICE
             */
            $invoiceNumber = $this->generateInvoice();

            /**
             * CREATE PAYMENT
             */
            $payment = Payment::create([
                'customer_id'   => $customer->id,
                'invoice_number'=> $invoiceNumber,
                'total_amount'  => $product->price,
                'method'        => $paymentMethod,
                'status'        => 'paid',
                'paid_at'       => now(),
            ]);

            /**
             * CREATE PAYMENT ITEM
             */
            PaymentItem::create([
                'payment_id' => $payment->id,
                'product_id' => $product->id,
                'quantity'   => 1,
                'price'      => $product->price,
                'subtotal'   => $product->price,
            ]);

            return $payment;
        });
    }

    /**
     * CALCULATE TOTAL PAYMENT
     */
    public function calculateTotal($paymentId)
    {
        $payment = Payment::find($paymentId);

        if (!$payment) {
            throw new \Exception(
                'Payment tidak ditemukan!'
            );
        }

        $total = PaymentItem::where(
            'payment_id',
            $paymentId
        )->sum('subtotal');

        $payment->update([
            'total_amount' => $total
        ]);

        return $payment;
    }

    /**
     * CANCEL PAYMENT
     */
    public function cancelPayment($paymentId)
    {
        $payment = Payment::where(
            'id',
            $paymentId
        )
        ->where('status', 'paid')
        ->first();

        if (!$payment) {
            throw new \Exception(
                'Pembayaran tidak ditemukan!'
            );
        }

        $payment->update([
            'status' => 'cancelled'
        ]);

        return $payment;
    }

    /**
     * GET CUSTOMER PAYMENTS
     */
    public function getCustomerPayments($customerId)
    {
        return Payment::where(
            'customer_id',
            $customerId
        )->get();
    }

    public function generateInvoice()
    {
        $today = now()->format('Ymd');

        $latestPayment = Payment::whereDate('created_at', today())
            ->latest('id')
            ->first();

        $nextSequence = 1;
        if ($latestPayment && $latestPayment->invoice_number) {
            $parts = explode('-', $latestPayment->invoice_number);
            if (count($parts) === 3) {
                $nextSequence = intval($parts[2]) + 1;
            }
        }

        $sequence = str_pad($nextSequence, 4, '0', STR_PAD_LEFT);

        return 'INV-' . $today . '-' . $sequence;
    }

    public function getTodayRevenue()
    {
        return Payment::where(
            'status',
            'paid'
        )
        ->whereDate(
            'paid_at',
            today()
        )
        ->sum('total_amount');
    }

    /**
     * GET TOTAL REVENUE
     */
    public function getTotalRevenue()
    {
        return Payment::where(
            'status',
            'paid'
        )->sum('total_amount');
    }

    public function getAllPayments()
    {
        return Payment::all();
    }

    public function getFilteredPayments($filter = null, $dateFrom = null, $dateTo = null, $search = null)
    {
        $query = Payment::with([
            'customer',
            'items.product',
        ])->orderByDesc('paid_at');

        // --- Date Filters ---
        if ($filter === 'today') {
            $query->whereDate('paid_at', today());
        } elseif ($filter === 'week') {
            $query->whereBetween('paid_at', [
                now()->startOfWeek(),
                now()->endOfWeek(),
            ]);
        } elseif ($filter === 'month') {
            $query->whereMonth('paid_at', now()->month)
                  ->whereYear('paid_at', now()->year);
        } elseif ($filter === 'custom' && $dateFrom && $dateTo) {
            $query->whereBetween('paid_at', [
                \Carbon\Carbon::parse($dateFrom)->startOfDay(),
                \Carbon\Carbon::parse($dateTo)->endOfDay(),
            ]);
        }

        // --- Search Filter ---
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'ilike', '%' . $search . '%')
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'ilike', '%' . $search . '%');
                  });
            });
        }

        return $query->get();
    }

    /**
     * GET PAYMENT BY ID
     */
    public function getPaymentById($id)
    {
        $payment = Payment::with([
            'customer',
            'items.product.category',
        ])->find($id);

        if (!$payment) {
            throw new \Exception('Pembayaran tidak ditemukan!');
        }

        return $payment;
    }
}