<div>
    <h1 class="h3 mb-4">Assigned orders</h1>
    @forelse ($assignments as $assignment)
        @php($order = $assignment->order)
        <article class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <strong>{{ $order->order_number }}</strong>
                    <span>{{ ucwords(str_replace('_', ' ', $order->delivery_status)) }}</span>
                </div>
                <h2 class="h5 mt-3">{{ $order->customer_name }}</h2>
                <p class="mb-1"><a href="tel:{{ $order->phone_number }}">Call {{ $order->phone_number }}</a></p>
                <p>{{ $order->customer_address_snapshot }}</p>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-primary" target="_blank" rel="noopener"
                        href="https://www.google.com/maps/dir/?api=1&amp;destination={{ $order->customer_latitude }},{{ $order->customer_longitude }}">Directions</a>
                    <a class="btn btn-primary" href="{{ route('delivery.orders.show', $order->id) }}">View order</a>
                </div>
            </div>
        </article>
    @empty
        <div class="card"><div class="card-body">There are no current assigned orders.</div></div>
    @endforelse
</div>
