<?php

namespace App\Http\Livewire\Admin\Orders;

use App\Models\Order;
use Livewire\Component;

class OnlineOrders extends Component
{
    public $search = '';
    public $status = '';
    public $date_from;
    public $date_to;

    public function render()
    {
        $orders = Order::where('order_source', 'online')
            ->when($this->search !== '', function ($query) {
                $query->where(function ($subQuery) {
                    $subQuery->where('order_number', 'like', '%'.$this->search.'%')
                        ->orWhere('customer_name', 'like', '%'.$this->search.'%')
                        ->orWhere('phone_number', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->status !== '', function ($query) {
                $query->where('status', (int) $this->status);
            })
            ->when($this->date_from, function ($query) {
                $query->whereDate('order_date', '>=', $this->date_from);
            })
            ->when($this->date_to, function ($query) {
                $query->whereDate('order_date', '<=', $this->date_to);
            })
            ->latest('id')
            ->paginate(20);

        return view('livewire.admin.orders.online-orders', [
            'orders' => $orders,
        ])->layout('layouts.app');
    }
}
