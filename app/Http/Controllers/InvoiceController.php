<?php

namespace App\Http\Controllers;

use App\Http\Requests\InvoiceIndexRequest;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(InvoiceIndexRequest $request): View
    {
        $query = Invoice::visibleTo($request->user())->with('booking.package', 'booking.studio', 'client:id,full_name')
            ->search($request->validated('q'), $request->user()->isPhotographer());
        if ($request->filled('status')) {
            $query->where('payment_status', $request->validated('status'));
        }

        return view('invoices.index', [
            'invoices' => $query->latest('id')->paginate(12)->withQueryString(),
            'portal' => $request->user()->role,
        ]);
    }

    public function show(Request $request, Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);
        $invoice->load('client:id,full_name,email,phone,address', 'booking.package', 'booking.studio', 'booking.photographer:id,full_name');

        return view('invoices.show', ['invoice' => $invoice, 'portal' => $request->user()->role]);
    }
}
