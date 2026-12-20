<div>
    <div class="row align-items-center justify-content-between mb-4">
        <div class="col"><h5 class="fw-500 text-white">Delivery Boys</h5></div>
    </div>
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card"><div class="card-body">
                <h6>{{ $userId ? 'Edit delivery account' : 'Create delivery account' }}</h6>
                <form wire:submit.prevent="save">
                    <div class="mb-2"><label class="form-label">Name</label><input class="form-control" wire:model.defer="name">@error('name') <span class="text-danger">{{ $message }}</span> @enderror</div>
                    <div class="mb-2"><label class="form-label">Email</label><input type="email" class="form-control" wire:model.defer="email">@error('email') <span class="text-danger">{{ $message }}</span> @enderror</div>
                    <div class="mb-2"><label class="form-label">Mobile</label><input class="form-control" wire:model.defer="phone">@error('phone') <span class="text-danger">{{ $message }}</span> @enderror</div>
                    <div class="mb-2"><label class="form-label">Password {{ $userId ? '(leave blank to keep current)' : '' }}</label><input type="password" class="form-control" wire:model.defer="password">@error('password') <span class="text-danger">{{ $message }}</span> @enderror</div>
                    <label class="form-check form-switch mb-3"><input type="checkbox" class="form-check-input" wire:model="is_active"><span class="form-check-label">Active</span></label>
                    <button class="btn btn-primary" type="submit">{{ $userId ? 'Save changes' : 'Create account' }}</button>
                    @if ($userId) <button class="btn btn-secondary" type="button" wire:click="cancelEdit">Cancel</button> @endif
                </form>
            </div></div>
        </div>
        <div class="col-lg-7">
            <div class="card"><div class="card-body table-responsive">
                <table class="table">
                    <thead><tr><th>Name</th><th>Contact</th><th>Assigned now</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($deliveryBoys as $boy)
                            <tr>
                                <td>{{ $boy->name }}</td><td>{{ $boy->email }}<br>{{ $boy->phone }}</td>
                                <td>{{ $assignedCounts[$boy->id] ?? 0 }}</td>
                                <td>{{ (int) $boy->is_active === 1 ? 'Active' : 'Inactive' }}</td>
                                <td><button class="btn btn-sm btn-outline-primary" wire:click="edit({{ $boy->id }})">Edit</button>
                                    <button class="btn btn-sm btn-outline-secondary" wire:click="toggle({{ $boy->id }})">Toggle</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center">No delivery accounts yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div></div>
        </div>
    </div>
</div>
