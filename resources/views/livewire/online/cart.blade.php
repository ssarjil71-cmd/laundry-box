<div>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Your cart</h1>
        <a href="{{ route('online.shop') }}">Continue shopping</a>
    </div>
    @error('cart') <div class="alert alert-danger">{{ $message }}</div> @enderror

    @forelse ($lines as $line)
        <div class="card mb-3">
            <div class="card-body row align-items-center g-3">
                <div class="col-md-5">
                    <strong>{{ $line['detail']->service->service_name }}</strong>
                    <div class="text-muted">{{ $line['detail']->serviceType->service_type_name }} ·
                        {{ getCurrency() }} {{ number_format($line['detail']->service_price, 2) }}
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Quantity / weight</label>
                    <input type="number" min="0.1" max="999" step="0.1" class="form-control"
                        value="{{ $line['quantity'] }}"
                        wire:change="updateQuantity({{ $line['detail']->id }}, $event.target.value)">
                </div>
                <div class="col-md-2">{{ getCurrency() }} {{ number_format($line['line_total'], 2) }}</div>
                <div class="col-md-2">
                    <button class="btn btn-link text-danger" type="button" wire:click="remove({{ $line['detail']->id }})">Remove</button>
                </div>
            </div>
        </div>
    @empty
        <div class="card"><div class="card-body">Your cart is empty.</div></div>
    @endforelse

    @if ($lines->isNotEmpty())
        <div class="card">
            <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
                <strong>Subtotal: {{ getCurrency() }} {{ number_format($subtotal, 2) }}</strong>
                <a class="btn btn-primary" href="{{ $orderingAvailable ? route('online.checkout') : '#' }}"
                    @if (!$orderingAvailable) aria-disabled="true" @endif>Proceed to checkout</a>
            </div>
        </div>
    @endif
</div>
