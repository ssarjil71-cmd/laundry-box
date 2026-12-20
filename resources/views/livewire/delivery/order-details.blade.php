<div>
    <a href="{{ route('delivery.dashboard') }}">← Assigned orders</a>
    <article class="card mt-3">
        <div class="card-body">
            <h1 class="h4">{{ $order->order_number }}</h1>
            <h2 class="h5">{{ $order->customer_name }}</h2>
            <p><a href="tel:{{ $order->phone_number }}">Call {{ $order->phone_number }}</a></p>
            <p>{{ $order->customer_address_snapshot }}</p>
            <p>{{ $order->customer_latitude }}, {{ $order->customer_longitude }}</p>
            <a class="btn btn-outline-primary mb-3" target="_blank" rel="noopener"
                href="https://www.google.com/maps/dir/?api=1&amp;destination={{ $order->customer_latitude }},{{ $order->customer_longitude }}">Open directions</a>
            <h3 class="h6">Laundry items</h3>
            @foreach ($lines as $line)
                <p class="mb-1">{{ $line->service_name }} × {{ $line->service_quantity }}</p>
            @endforeach
            <hr>
            <p>Current delivery status: {{ ucwords(str_replace('_', ' ', $order->delivery_status)) }}</p>
            @error('status') <div class="alert alert-danger">{{ $message }}</div> @enderror
            @php
                $nextStatus = [
                    'assigned' => 'pickup_pending',
                    'pickup_pending' => 'picked_up',
                    'picked_up' => 'delivered_to_laundry',
                    'ready_for_delivery' => 'out_for_delivery',
                    'out_for_delivery' => 'delivered',
                ][$order->delivery_status] ?? null;
            @endphp
            @if ($nextStatus)
                <button class="btn btn-primary btn-lg w-100" wire:click="updateStatus('{{ $nextStatus }}')">
                    Mark {{ ucwords(str_replace('_', ' ', $nextStatus)) }}
                </button>
            @endif
        </div>
    </article>
</div>
