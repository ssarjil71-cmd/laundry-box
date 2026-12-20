<div>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Laundry services</h1>
            <p class="text-muted mb-0">Choose a service and quantity to start an order.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('online.cart') }}">View cart ({{ $cartCount }})</a>
    </div>

    @if (!$orderingAvailable)
        <div class="alert alert-warning">Online ordering is currently closed. You can still browse available services.</div>
    @endif
    <input class="form-control mb-4" type="search" placeholder="Search services" wire:model.debounce.300ms="search">
    @error('cart') <div class="alert alert-danger">{{ $message }}</div> @enderror

    <div class="row g-3">
        @forelse ($services as $service)
            <div class="col-12 col-sm-6 col-lg-4">
                <article class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3">
                            @if ($service->icon)
                                <img src="{{ asset('assets/img/service-icons/'.$service->icon) }}" alt="" style="width:56px;height:56px;object-fit:contain">
                            @endif
                            <h2 class="h5 mb-0">{{ $service->service_name }}</h2>
                        </div>
                        @if ($service->description)
                            <p class="text-muted mt-3 mb-2">{{ $service->description }}</p>
                        @endif
                        <ul class="list-unstyled mt-3 mb-0">
                            @foreach ($service->serviceDetails as $detail)
                                <li class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                    <span>{{ $detail->serviceType->service_type_name }}</span>
                                    <span>{{ getCurrency() }} {{ number_format($detail->service_price, 2) }}</span>
                                    <button class="btn btn-sm btn-outline-primary" type="button"
                                        wire:click="addToCart({{ $detail->id }})" @if (!$orderingAvailable) disabled @endif>
                                        Add
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12"><p>No active services are available right now.</p></div>
        @endforelse
    </div>
</div>
