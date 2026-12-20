<?php

namespace App\Http\Middleware;

use Auth;
use Closure;
use Illuminate\Http\Request;

class Delivery
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->route('delivery.login');
        }

        if ((int) Auth::user()->user_type !== \App\Models\User::TYPE_DELIVERY) {
            abort(403);
        }
        if ((int) Auth::user()->is_active !== 1) {
            Auth::logout();
            return redirect()->route('delivery.login');
        }

        return $next($request);
    }
}
