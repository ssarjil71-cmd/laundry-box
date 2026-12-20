<div>
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
        <h5 class="fw-500 text-white">Online Order {{ $order->order_number }}</h5>
        <a class="btn btn-white text-primary" href="{{ route('admin.online_orders') }}">Back to online orders</a>
    </div>
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card mb-3"><div class="card-body">
                <h6>Customer and order details</h6>
                <p class="mb-1">{{ $order->customer_name }} · <a href="tel:{{ $order->phone_number }}">{{ $order->phone_number }}</a></p>
                <p class="mb-1">{{ $order->customer_address_snapshot }}</p>
                <p class="mb-1">{{ $order->customer_address_type }} · {{ $order->customer_latitude }}, {{ $order->customer_longitude }}</p>
                <p class="mb-1">Distance from center: {{ $order->service_distance_km }} km</p>
                <p class="mb-1">Payment: {{ ucfirst($order->payment_status ?: 'pending') }} / {{ str_replace('_', ' ', $order->payment_method) }}
                    · <a href="{{ route('admin.view_single_order', $order->id) }}">Manage payments</a>
                </p>
                <p class="mb-0">Review: {{ ucfirst($order->online_review_status) }} · {{ getOrderStatus($order->status, true) }}</p>
                @if ($order->customer_latitude !== null && $order->customer_longitude !== null)
                    <a target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&amp;destination={{ $order->customer_latitude }},{{ $order->customer_longitude }}">Directions in Google Maps</a>
                @endif
            </div></div>
            <div class="card mb-3"><div class="card-body">
                <h6>Services</h6>
                @foreach ($lines as $line)
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span>{{ $line->service_name }} × {{ $line->service_quantity }}</span>
                        <span>{{ getCurrency() }} {{ number_format($line->service_detail_total, 2) }}</span>
                    </div>
                @endforeach
                <div class="d-flex justify-content-between mt-2"><span>Delivery</span><span>{{ getCurrency() }} {{ number_format($order->delivery_charge, 2) }}</span></div>
                <div class="d-flex justify-content-between fw-bold"><span>Total</span><span>{{ getCurrency() }} {{ number_format($order->total, 2) }}</span></div>
            </div></div>
            <div class="card"><div class="card-body">
                <h6>Assignment history</h6>
                @forelse ($assignmentHistory as $assignment)
                    <p class="mb-1">{{ $assignment->deliveryUser->name }} — assigned by {{ $assignment->assigner->name }}
                        at {{ $assignment->assigned_at->format('d/m/Y H:i') }}
                        @if (!$assignment->is_current) (reassigned) @else (current) @endif
                    </p>
                @empty
                    <p class="mb-0 text-muted">No delivery assignment yet.</p>
                @endforelse
            </div></div>
        </div>
        <div class="col-lg-5">
            <div class="card mb-3"><div class="card-body">
                <div id="order-location-map" wire:ignore style="height: 300px"></div>
                <small class="text-muted">Map tiles are provided by OpenStreetMap.</small>
            </div></div>
            <div class="card mb-3"><div class="card-body">
                <h6>Review and order status</h6>
                <button class="btn btn-success btn-sm" wire:click="accept">Accept order</button>
                <button class="btn btn-danger btn-sm" wire:click="reject">Reject order</button>
                <div class="mt-3">
                    <label class="form-label">Processing status</label>
                    <select class="form-select" wire:model="new_status">
                        <option value="0">Pending</option><option value="1">Processing</option>
                        <option value="2">Ready To Deliver</option><option value="3">Delivered</option><option value="4">Returned</option>
                    </select>
                    <button class="btn btn-primary btn-sm mt-2" wire:click="updateStatus">Update status</button>
                </div>
            </div></div>
            <div class="card"><div class="card-body">
                @if ($order->delivery_status === null)
                    <p class="mb-0 text-muted">This order is for customer pickup; no delivery assignment is needed.</p>
                @else
                    <h6>Assign delivery boy</h6>
                    <select class="form-select" wire:model="delivery_user_id">
                        <option value="">Choose an active delivery account</option>
                        @foreach ($deliveryBoys as $boy)
                            <option value="{{ $boy->id }}">{{ $boy->name }} — {{ $boy->phone }}</option>
                        @endforeach
                    </select>
                    @error('delivery_user_id') <span class="text-danger">{{ $message }}</span> @enderror
                    <button class="btn btn-primary btn-sm mt-2" wire:click="assignDeliveryBoy">Assign / reassign</button>
                @endif
            </div></div>
        </div>
    </div>
    @push('js')
        <script>
            document.addEventListener('livewire:load', function () {
                var element = document.getElementById('order-location-map');
                if (!element || !window.L) return;
                var customer = [{{ (float) $order->customer_latitude }}, {{ (float) $order->customer_longitude }}];
                var center = [{{ (float) $order->service_center_latitude }}, {{ (float) $order->service_center_longitude }}];
                var map = L.map(element).setView(customer, 13);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
                L.marker(customer).addTo(map).bindPopup('Customer');
                if (center[0] !== 0 || center[1] !== 0) L.marker(center).addTo(map).bindPopup('Service center');
            });
        </script>
    @endpush
</div>
