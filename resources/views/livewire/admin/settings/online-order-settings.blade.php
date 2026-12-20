<div>
    <div class="row align-items-center justify-content-between mb-4">
        <div class="col">
            <h5 class="fw-500 text-white">Online Ordering &amp; Service Area Settings</h5>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form wire:submit.prevent="save">
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="online-enabled" wire:model="enabled">
                    <label class="form-check-label" for="online-enabled">Enable public online ordering</label>
                </div>

                <h6>Service center</h6>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Center name</label>
                        <input class="form-control" wire:model.defer="center_name">
                        @error('center_name') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Center address</label>
                        <input class="form-control" wire:model.defer="center_address">
                        @error('center_address') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Center latitude</label>
                        <input id="center-latitude" type="number" step="any" class="form-control" wire:model.defer="center_latitude">
                        @error('center_latitude') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Center longitude</label>
                        <input id="center-longitude" type="number" step="any" class="form-control" wire:model.defer="center_longitude">
                        @error('center_longitude') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-12 mb-2">
                        <div id="service-center-map" wire:ignore style="height: 320px; border-radius: .5rem;"></div>
                        <small class="text-muted">Click the map to set the service-center pin. Map tiles are provided by OpenStreetMap.</small>
                    </div>
                    @error('service_radius_km') <div class="col-12"><span class="text-danger">{{ $message }}</span></div> @enderror
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Service radius (km)</label>
                        <input type="number" min="0.1" step="0.1" class="form-control" wire:model.defer="service_radius_km">
                    </div>
                </div>

                <h6 class="mt-3">Order availability and charges</h6>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Minimum order amount</label>
                        <input type="number" min="0" step="0.01" class="form-control" wire:model.defer="minimum_order_amount">
                        @error('minimum_order_amount') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Delivery charge</label>
                        <input type="number" min="0" step="0.01" class="form-control" wire:model.defer="delivery_charge">
                        @error('delivery_charge') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Free delivery threshold (optional)</label>
                        <input type="number" min="0" step="0.01" class="form-control" wire:model.defer="free_delivery_threshold">
                        @error('free_delivery_threshold') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Open time (optional)</label>
                        <input type="time" class="form-control" wire:model.defer="opens_at">
                        @error('opens_at') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Close time (optional)</label>
                        <input type="time" class="form-control" wire:model.defer="closes_at">
                        @error('closes_at') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label d-block">Order days</label>
                        @foreach ([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'] as $day => $label)
                            <label class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" value="{{ $day }}" wire:model="order_days">
                                <span class="form-check-label">{{ $label }}</span>
                            </label>
                        @endforeach
                        @error('order_days') <span class="text-danger d-block">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" wire:model="pickup_available">
                            <span class="form-check-label">Pickup available</span>
                        </label>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" wire:model="delivery_available">
                            <span class="form-check-label">Delivery available</span>
                        </label>
                        @error('delivery_available') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Save settings</button>
            </form>
        </div>
    </div>

    @push('js')
        <script>
            document.addEventListener('livewire:load', function () {
                var mapElement = document.getElementById('service-center-map');
                if (!mapElement || !window.L) return;

                var latInput = document.getElementById('center-latitude');
                var lngInput = document.getElementById('center-longitude');
                var lat = parseFloat(latInput.value);
                var lng = parseFloat(lngInput.value);
                var hasPoint = Number.isFinite(lat) && Number.isFinite(lng);
                var map = L.map(mapElement).setView(hasPoint ? [lat, lng] : [0, 0], hasPoint ? 13 : 2);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);
                var marker = hasPoint ? L.marker([lat, lng], { draggable: true }).addTo(map) : null;

                function setPoint(point) {
                    if (!marker) marker = L.marker(point, { draggable: true }).addTo(map);
                    marker.setLatLng(point);
                    map.setView(point, 13);
                    Livewire.emit('serviceCenterPicked', point[0], point[1]);
                }

                map.on('click', function (event) {
                    setPoint([event.latlng.lat, event.latlng.lng]);
                });
                if (marker) marker.on('dragend', function (event) {
                    var point = event.target.getLatLng();
                    setPoint([point.lat, point.lng]);
                });
            });
        </script>
    @endpush
</div>
