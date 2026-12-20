<div>
    <h1 class="h3 mb-4">My online orders</h1>
    @forelse ($orders as $order)
        <a href="{{ route('customer.orders.show', $order->id) }}" class="card text-dark text-decoration-none mb-3">
            <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <strong>{{ $order->order_number }}</strong>
                    <div class="text-muted">{{ \Carbon\Carbon::parse($order->order_date)->format('d M Y') }}</div>
                </div>
                <div>{{ $order->online_review_status === 'rejected' ? 'Rejected' : getOrderStatus($order->status, true) }}</div>
                <div>{{ getCurrency() }} {{ number_format($order->total, 2) }}</div>
                <div>Payment: {{ ucfirst($order->payment_status ?: 'pending') }}</div>
            </div>
        </a>
    @empty
        <div class="card"><div class="card-body">No online orders yet. <a href="{{ route('online.shop') }}">Browse services</a>.</div></div>
    @endforelse
</div>
