<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class OnlineLogoutController extends Controller
{
    public function customer()
    {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('online.shop');
    }

    public function delivery()
    {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('delivery.login');
    }
}
