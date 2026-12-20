<?php

namespace App\Http\Livewire\Online;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class CustomerOrders extends Component
{
    public function render()
    {
        $customer = Customer::where('user_id', Auth::id())->firstOrFail();
        $orders = Order::where('customer_id', $customer->id)
            ->where('order_source', 'online')
            ->latest('id')
            ->get();

        return view('livewire.online.customer-orders', [
            'orders' => $orders,
        ])->layout('layouts.public');
    }
}
