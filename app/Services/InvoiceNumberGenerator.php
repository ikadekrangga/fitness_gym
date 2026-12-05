<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Issues invoice numbers INV-YYYYMMDD-NNNN that reset daily.
 *
 * The daily counter row is locked (SELECT ... FOR UPDATE) before it is
 * incremented, so two cashiers paying at the same moment always receive
 * different numbers. Must be called inside the payment's DB transaction.
 */
class InvoiceNumberGenerator
{
    public function next(): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('InvoiceNumberGenerator::next() must run inside a database transaction.');
        }

        $date = now()->format('Ymd');

        DB::table('invoice_sequences')->insertOrIgnore([
            'date' => $date,
            'last_number' => $this->highestExistingNumber($date),
        ]);

        $current = DB::table('invoice_sequences')->where('date', $date)->lockForUpdate()->value('last_number');
        $next = $current + 1;

        DB::table('invoice_sequences')->where('date', $date)->update(['last_number' => $next]);

        return sprintf('INV-%s-%04d', $date, $next);
    }

    /** Continue after invoices issued before the sequence table existed. */
    private function highestExistingNumber(string $date): int
    {
        $last = DB::table('payments')
            ->where('invoice_number', 'like', "INV-{$date}-%")
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        return $last ? (int) substr($last, -4) : 0;
    }
}
