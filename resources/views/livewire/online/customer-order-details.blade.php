<div>
    <a href="{{ route('customer.orders') }}">← My orders</a>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 my-3">
        <h1 class="h3 mb-0">Order {{ $order->order_number }}</h1>
        <span class="badge bg-primary">{{ $order->online_review_status === 'rejected' ? 'Rejected' : getOrderStatus($order->status, true) }}</span>
    </div>
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card mb-3"><div class="card-body">
                <h2 class="h5">Services</h2>
                @foreach ($lines as $line)
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span>{{ $line->service_name }} × {{ $line->service_quantity }}</span>
                        <span>{{ getCurrency() }} {{ number_format($line->service_detail_total, 2) }}</span>
                    </div>
                @endforeach
                <div class="d-flex justify-content-between mt-3 fw-bold">
                    <span>Total</span><span>{{ getCurrency() }} {{ number_format($order->total, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Payment status</span><span>{{ ucfirst($order->payment_status ?: 'pending') }}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Payment method</span><span>{{ str_replace('_', ' ', ucfirst($order->payment_method ?: '')) }}</span>
                </div>
            </div></div>
            <div class="card"><div class="card-body">
                <h2 class="h5">Delivery progress</h2>
                <p class="mb-1">Order status: {{ getOrderStatus($order->status, true) }}</p>
                <p class="mb-1">Store review: {{ ucfirst($order->online_review_status ?: 'pending') }}</p>
                <p class="mb-0">Delivery status: {{ $order->delivery_status ? ucwords(str_replace('_', ' ', $order->delivery_status)) : 'Store pickup' }}</p>
                @if ($order->currentDeliveryAssignment && $order->delivery_status !== 'delivered')
                    <p class="mt-2 mb-0">Delivery contact: {{ $order->currentDeliveryAssignment->deliveryUser->name }}
                        · <a href="tel:{{ $order->currentDeliveryAssignment->deliveryUser->phone }}">{{ $order->currentDeliveryAssignment->deliveryUser->phone }}</a>
                    </p>
                @endif
            </div></div>
        </div>
        <div class="col-lg-5">
            <div class="card"><div class="card-body">
                <h2 class="h5">Address saved with this order</h2>
                <p>{{ $order->customer_address_snapshot }}</p>
                <p class="mb-0">{{ $order->customer_address_type }} · {{ $order->customer_latitude }}, {{ $order->customer_longitude }}</p>
                @if ($order->customer_latitude !== null && $order->customer_longitude !== null)
                    <a target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat={{ $order->customer_latitude }}&mlon={{ $order->customer_longitude }}#map=16/{{ $order->customer_latitude }}/{{ $order->customer_longitude }}">View map</a>
                @endif
            </div></div>
        </div>
    </div>
</div>
