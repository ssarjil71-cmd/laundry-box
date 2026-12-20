<div class="row justify-content-center">
    <div class="col-12 col-md-6 col-lg-5">
        <div class="card"><div class="card-body">
            <h1 class="h4">Delivery team login</h1>
            <form wire:submit.prevent="login">
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" wire:model.defer="email" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" class="form-control" wire:model.defer="password" required>
                </div>
                @error('login') <div class="alert alert-danger">{{ $message }}</div> @enderror
                <button class="btn btn-primary w-100" type="submit">Log in</button>
            </form>
        </div></div>
    </div>
</div>
