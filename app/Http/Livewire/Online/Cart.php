<?php

namespace App\Http\Livewire\Online;

use App\Models\OnlineOrderSetting;
use App\Services\OnlineCart;
use App\Services\ServiceArea;
use Livewire\Component;

class Cart extends Component
{
    public function render()
    {
        $cart = app(OnlineCart::class);
        $settings = OnlineOrderSetting::current();

        return view('livewire.online.cart', [
            'lines' => $cart->lines(),
            'subtotal' => $cart->subtotal(),
            'settings' => $settings,
            'orderingAvailable' => $settings
                ? app(ServiceArea::class)->orderingIsAvailable($settings)
                : false,
        ])->layout('layouts.public');
    }

    public function updateQuantity($detailId, $quantity)
    {
        $quantity = filter_var($quantity, FILTER_VALIDATE_FLOAT);
        if ($quantity === false || $quantity < 0.1 || $quantity > 999) {
            $this->addError('cart', 'Enter a quantity between 0.1 and 999.');
            return;
        }

        $cart = session(OnlineCart::SESSION_KEY, []);
        if (!array_key_exists($detailId, $cart)) {
            $this->addError('cart', 'That item is not in your cart.');
            return;
        }

        $cart[$detailId] = $quantity;
        session([OnlineCart::SESSION_KEY => $cart]);
    }

    public function remove($detailId)
    {
        $cart = session(OnlineCart::SESSION_KEY, []);
        unset($cart[$detailId]);
        session([OnlineCart::SESSION_KEY => $cart]);
    }
}
