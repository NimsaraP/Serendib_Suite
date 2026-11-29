<dl class="invoice-stat-grid">
    @foreach ($totals as $label => $amount)
        <div class="stat-card"><dt>{{ $label }}</dt><dd class="invoice-stat-amount">LKR {{ $amount }}</dd><p>Across all {{ $count }} of your invoices</p></div>
    @endforeach
</dl>
