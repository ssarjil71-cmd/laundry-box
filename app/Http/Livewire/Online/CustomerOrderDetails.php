<?php

namespace App\Http\Livewire\Online;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetails;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class CustomerOrderDetails extends Component
{
    public $order;
    public $lines;
    public $payments;

    public function mount($id)
    {
        $customer = Customer::where('user_id', Auth::id())->firstOrFail();
        $this->order = Order::where('id', $id)
            ->where('customer_id', $customer->id)
            ->where('order_source', 'online')
            ->firstOrFail();
        $this->lines = OrderDetails::where('order_id', $this->order->id)->get();
        $this->payments = Payment::where('order_id', $this->order->id)->get();
    }

    public function render()
    {
        return view('livewire.online.customer-order-details')->layout('layouts.public');
    }
}
