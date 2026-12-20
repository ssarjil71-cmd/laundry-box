<div>
    <h1 class="h3 mb-4">Checkout</h1>
    @error('checkout') <div class="alert alert-danger">{{ $message }}</div> @enderror
    @if (!$settings || !$settings->enabled)
        <div class="alert alert-warning">Online ordering is currently unavailable.</div>
    @endif
    @if ($lines->isEmpty())
        <div class="alert alert-info">Your cart is empty. <a href="{{ route('online.shop') }}">Browse services</a>.</div>
    @else
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card mb-4"><div class="card-body">
                    <h2 class="h5">Contact and address</h2>
                    <div class="mb-3">
                        <label class="form-label">Full name</label>
                        <input class="form-control" wire:model.defer="name">
                        @error('name') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mobile number</label>
                        <input class="form-control" wire:model.defer="phone">
                        @error('phone') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Street address</label>
                        <textarea class="form-control" rows="2" wire:model.defer="address"></textarea>
                        @error('address') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Area / locality</label>
                            <input class="form-control" wire:model.defer="area">
                            @error('area') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Landmark (optional)</label>
                            <input class="form-control" wire:model.defer="landmark">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Address type</label>
                            <select class="form-select" wire:model.defer="address_type">
                                <option>Home</option><option>Office</option><option>Other</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Preferred date</label>
                            <input type="date" min="{{ now()->toDateString() }}" class="form-control" wire:model.defer="delivery_date">
                            @error('delivery_date') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div></div>

                <div class="card mb-4"><div class="card-body">
                    <h2 class="h5">Choose pickup or delivery</h2>
                    @if ($settings && $settings->pickup_available)
                        <label class="form-check">
                            <input class="form-check-input" type="radio" value="pickup" wire:model="fulfilment">
                            <span class="form-check-label">I will drop off and collect at the store</span>
                        </label>
                    @endif
                    @if ($settings && $settings->delivery_available)
                        <label class="form-check">
                            <input class="form-check-input" type="radio" value="delivery" wire:model="fulfilment">
                            <span class="form-check-label">Home pickup and delivery</span>
                        </label>
                    @endif
                    @error('fulfilment') <span class="text-danger">{{ $message }}</span> @enderror
                    <div class="mt-3">
                        <label class="form-label">Payment</label>
                        <input class="form-control" readonly value="{{ $fulfilment === 'delivery' ? 'Cash on delivery' : 'Pay at store' }}">
                    </div>
                </div></div>

                <div class="card"><div class="card-body">
                    <h2 class="h5">Confirm your location</h2>
                    <p class="small text-muted">Use the button or click/drag the pin. If location permission is denied, set the pin manually. Map tiles come from OpenStreetMap and may receive the map coordinates.</p>
                    <button class="btn btn-outline-primary mb-3" type="button" onclick="useCustomerLocation()">Use My Current Location</button>
                    <div id="customer-location-map" wire:ignore style="height: 320px; border-radius: .5rem;"></div>
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <label class="form-label">Latitude</label>
                            <input id="customer-latitude" type="number" step="any" class="form-control" wire:model.defer="latitude">
                            @error('latitude') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Longitude</label>
                            <input id="customer-longitude" type="number" step="any" class="form-control" wire:model.defer="longitude">
                            @error('longitude') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <button class="btn btn-outline-secondary btn-sm mt-2" type="button" wire:click="calculateDistance">Check distance</button>
                    @if ($distanceKm !== null)
                        <p class="mt-2 mb-0">Distance from service center: <strong>{{ number_format($distanceKm, 2) }} km</strong></p>
                    @endif
                    @error('location') <div class="alert alert-danger mt-2 mb-0">{{ $message }}</div> @enderror
                </div></div>
            </div>
            <div class="col-lg-5">
                <div class="card"><div class="card-body">
                    <h2 class="h5">Order summary</h2>
                    @foreach ($lines as $line)
                        <div class="d-flex justify-content-between gap-2 py-2 border-bottom">
                            <span>{{ $line['detail']->service->service_name }} ({{ $line['detail']->serviceType->service_type_name }} × {{ $line['quantity'] }})</span>
                            <span>{{ getCurrency() }} {{ number_format($line['line_total'], 2) }}</span>
                        </div>
                    @endforeach
                    <div class="d-flex justify-content-between mt-3"><span>Subtotal</span><span>{{ getCurrency() }} {{ number_format($subtotal, 2) }}</span></div>
                    <div class="d-flex justify-content-between"><span>Delivery</span><span>{{ getCurrency() }} {{ number_format($deliveryCharge, 2) }}</span></div>
                    <div class="d-flex justify-content-between"><span>Tax</span><span>{{ getCurrency() }} {{ number_format($tax, 2) }}</span></div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold"><span>Total</span><span>{{ getCurrency() }} {{ number_format($total, 2) }}</span></div>
                    <p class="small text-muted mt-2">Minimum order: {{ getCurrency() }} {{ number_format($settings ? $settings->minimum_order_amount : 0, 2) }}</p>
                    <button class="btn btn-primary w-100 mt-2" type="button" wire:click="placeOrder" wire:loading.attr="disabled"
                        @if (!$settings || !$settings->enabled || $lines->isEmpty()) disabled @endif>
                        <span wire:loading.remove wire:target="placeOrder">Place Order</span>
                        <span wire:loading wire:target="placeOrder">Placing order…</span>
                    </button>
                </div></div>
            </div>
        </div>
    @endif

    @push('js')
        <script>
            var customerMap;
            var customerMarker;
            document.addEventListener('livewire:load', function () {
                var mapElement = document.getElementById('customer-location-map');
                if (!mapElement || !window.L) return;
                var centerPoint = @json($centerPoint);
                var savedLat = parseFloat(document.getElementById('customer-latitude').value);
                var savedLng = parseFloat(document.getElementById('customer-longitude').value);
                var savedPoint = Number.isFinite(savedLat) && Number.isFinite(savedLng) ? [savedLat, savedLng] : null;
                customerMap = L.map(mapElement).setView(savedPoint || centerPoint || [0, 0], savedPoint || centerPoint ? 13 : 2);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(customerMap);

                function setCustomerPoint(lat, lng) {
                    var point = [lat, lng];
                    if (!customerMarker) {
                        customerMarker = L.marker(point, { draggable: true }).addTo(customerMap);
                        customerMarker.on('dragend', function (event) {
                            var draggedPoint = event.target.getLatLng();
                            setCustomerPoint(draggedPoint.lat, draggedPoint.lng);
                        });
                    }
                    customerMarker.setLatLng(point);
                    customerMap.setView(point, 15);
                    Livewire.emit('customerPointPicked', lat, lng);
                }

                if (savedPoint) {
                    customerMarker = L.marker(savedPoint, { draggable: true }).addTo(customerMap);
                    customerMarker.on('dragend', function (event) {
                        var point = event.target.getLatLng();
                        setCustomerPoint(point.lat, point.lng);
                    });
                }
                customerMap.on('click', function (event) {
                    setCustomerPoint(event.latlng.lat, event.latlng.lng);
                });
                window.useCustomerLocation = function () {
                    if (!navigator.geolocation) {
                        alert('Location is not available in this browser. Click the map to set your location.');
                        return;
                    }
                    navigator.geolocation.getCurrentPosition(function (position) {
                        setCustomerPoint(position.coords.latitude, position.coords.longitude);
                    }, function () {
                        alert('Location permission was not granted. Click the map to set your location manually.');
                    }, { enableHighAccuracy: true, timeout: 10000 });
                };
            });
        </script>
    @endpush
</div>
