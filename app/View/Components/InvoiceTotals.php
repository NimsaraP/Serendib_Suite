<?php

namespace App\View\Components;

use App\Models\Invoice;
use App\Support\DecimalAmount;
use Illuminate\View\Component;
use Illuminate\View\View;

class InvoiceTotals extends Component
{
    public function render(): View
    {
        $total = 0;
        $paid = 0;
        $count = 0;
        foreach (Invoice::visibleTo(auth()->user())->select('total_amount', 'amount_paid')->cursor() as $invoice) {
            $total += DecimalAmount::cents($invoice->total_amount);
            $paid += DecimalAmount::cents($invoice->amount_paid);
            $count++;
        }
        $totals = [
            'Total invoiced' => DecimalAmount::format($total),
            'Payments received' => DecimalAmount::format($paid),
            'Outstanding balance' => DecimalAmount::format(max(0, $total - $paid)),
        ];

        return view('components.invoice-totals', compact('totals', 'count'));
    }
}
