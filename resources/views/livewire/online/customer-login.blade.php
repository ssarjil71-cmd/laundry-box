<div class="row justify-content-center">
    <div class="col-12 col-md-6 col-lg-5">
        <div class="card"><div class="card-body">
            <h1 class="h4">Customer login</h1>
            <form wire:submit.prevent="login">
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" wire:model.defer="email" required>
                    @error('email') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" class="form-control" wire:model.defer="password" required>
                    @error('password') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                @error('login') <div class="alert alert-danger">{{ $message }}</div> @enderror
                <button class="btn btn-primary w-100" type="submit">Log in and continue</button>
            </form>
            <p class="mt-3 mb-0">New customer? <a href="{{ route('customer.register') }}">Create an account</a></p>
        </div></div>
    </div>
</div>
