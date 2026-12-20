<?php

namespace App\Http\Livewire\Online;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class DeliveryLogin extends Component
{
    public $email;
    public $password;

    public function render()
    {
        return view('livewire.online.delivery-login')->layout('layouts.public');
    }

    public function login()
    {
        $this->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $rateLimitKey = 'delivery-login:'.sha1(request()->ip().'|'.strtolower($this->email));
        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $this->addError('login', 'Too many login attempts. Please wait before trying again.');
            return;
        }

        if (!Auth::attempt([
            'email' => $this->email,
            'password' => $this->password,
            'user_type' => User::TYPE_DELIVERY,
            'is_active' => 1,
        ])) {
            RateLimiter::hit($rateLimitKey, 60);
            $this->addError('login', 'The email or password is incorrect.');
            return;
        }

        RateLimiter::clear($rateLimitKey);
        request()->session()->regenerate();

        return redirect()->route('delivery.dashboard');
    }
}
