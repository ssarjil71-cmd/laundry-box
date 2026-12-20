<div class="row justify-content-center">
    <div class="col-12 col-md-7 col-lg-6">
        <div class="card"><div class="card-body">
            <h1 class="h4">Create a customer account</h1>
            <form wire:submit.prevent="register">
                <div class="mb-3">
                    <label class="form-label">Full name</label>
                    <input class="form-control" wire:model.defer="name" required>
                    @error('name') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" wire:model.defer="email" required>
                    @error('email') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Mobile number</label>
                    <input class="form-control" wire:model.defer="phone" required>
                    @error('phone') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                @if (isSMSEnabled())
                    <div class="mb-3">
                        <button class="btn btn-outline-primary" type="button" wire:click="sendOtp">Send SMS verification code</button>
                        @if ($otpSent)
                            <input class="form-control mt-2" inputmode="numeric" autocomplete="one-time-code" placeholder="6-digit code" wire:model.defer="otp">
                        @endif
                        @error('otp') <span class="text-danger d-block">{{ $message }}</span> @enderror
                    </div>
                @endif
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" class="form-control" wire:model.defer="password" required>
                    @error('password') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Confirm password</label>
                    <input type="password" class="form-control" wire:model.defer="password_confirmation" required>
                </div>
                <button class="btn btn-primary w-100" type="submit">Create account</button>
            </form>
            <p class="mt-3 mb-0">Already registered? <a href="{{ route('customer.login') }}">Log in</a></p>
        </div></div>
    </div>
</div>
