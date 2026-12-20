<?php

namespace App\Services;

use App\Models\ServiceDetail;

class OnlineCart
{
    const SESSION_KEY = 'online_order_cart';

    public function lines()
    {
        $cart = session(self::SESSION_KEY, []);
        $lines = collect();

        foreach ($cart as $detailId => $quantity) {
            $detail = ServiceDetail::with(['service', 'serviceType'])
                ->whereKey($detailId)
                ->whereHas('service', function ($query) {
                    $query->where('is_active', 1);
                })
                ->whereHas('serviceType', function ($query) {
                    $query->where('is_active', 1);
                })
                ->first();

            if ($detail) {
                $lines->push([
                    'detail' => $detail,
                    'quantity' => (float) $quantity,
                    'line_total' => round((float) $detail->service_price * (float) $quantity, 2),
                ]);
            }
        }

        return $lines;
    }

    public function subtotal()
    {
        return round($this->lines()->sum('line_total'), 2);
    }

    public function clear()
    {
        session()->forget(self::SESSION_KEY);
    }
}
