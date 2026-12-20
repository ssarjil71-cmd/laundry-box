<?php

namespace App\Http\Livewire\Admin\Orders;

use App\Models\DeliveryAssignment;
use App\Models\Order;
use App\Models\OrderDetails;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class OnlineOrderDetails extends Component
{
    public $order;
    public $lines;
    public $payments;
    public $deliveryBoys;
    public $delivery_user_id = '';
    public $new_status = 0;
    public $assignmentHistory;

    public function mount($id)
    {
        $this->order = Order::where('id', $id)->where('order_source', 'online')->firstOrFail();
        $this->new_status = (int) $this->order->status;
        $this->loadOrderData();
    }

    public function render()
    {
        return view('livewire.admin.orders.online-order-details')->layout('layouts.app');
    }

    public function accept()
    {
        $this->order->online_review_status = 'accepted';
        $this->order->save();
    }

    public function reject()
    {
        DB::transaction(function () {
            $order = Order::whereKey($this->order->id)->lockForUpdate()->firstOrFail();
            $order->online_review_status = 'rejected';
            $order->save();
            DeliveryAssignment::where('order_id', $order->id)
                ->where('is_current', 1)
                ->update(['is_current' => 0, 'released_at' => now()]);
        });
        $this->order->refresh();
        $this->loadOrderData();
    }

    public function updateStatus()
    {
        $status = $this->new_status;
        if (!in_array((string) $status, ['0', '1', '2', '3', '4'], true)) {
            $this->addError('status', 'Select a supported order status.');
            return;
        }
        $updated = DB::transaction(function () use ($status) {
            $order = Order::whereKey($this->order->id)->lockForUpdate()->firstOrFail();
            if ((int) $status > 0 && $order->online_review_status !== 'accepted') {
                return false;
            }

            $order->status = (int) $status;
            if ((int) $status === 2 && $order->delivery_status !== null) {
                $order->delivery_status = 'ready_for_delivery';
            } elseif ((int) $status === 3 && $order->delivery_status !== null) {
                $order->delivery_status = 'delivered';
            }
            $order->save();
            $this->order = $order;

            return true;
        });

        if (!$updated) {
            $this->addError('status', 'Accept the order before changing its processing status.');
            return;
        }
        $this->new_status = (int) $status;
        $smsError = sendOrderStatusChangeSMS($this->order->id, (int) $status);
        if ($smsError) {
            $this->dispatchBrowserEvent('alert', [
                'type' => 'error',
                'title' => 'SMS notification',
                'message' => 'The order status was updated, but the SMS could not be sent.',
            ]);
        }
    }

    public function assignDeliveryBoy()
    {
        if ($this->order->delivery_status === null) {
            $this->addError('delivery_user_id', 'Customer pickup orders do not need a delivery assignment.');
            return;
        }
        if ($this->order->online_review_status !== 'accepted') {
            $this->addError('delivery_user_id', 'Accept the order before assigning a delivery account.');
            return;
        }
        $this->validate([
            'delivery_user_id' => 'required|integer|exists:users,id',
        ]);
        $deliveryBoy = User::where('id', $this->delivery_user_id)
            ->where('user_type', User::TYPE_DELIVERY)
            ->where('is_active', 1)
            ->first();

        if (!$deliveryBoy) {
            $this->addError('delivery_user_id', 'Select an active delivery account.');
            return;
        }

        $assigned = DB::transaction(function () use ($deliveryBoy) {
            $order = Order::whereKey($this->order->id)->lockForUpdate()->firstOrFail();
            if ($order->online_review_status !== 'accepted'
                || $order->delivery_status === null
                || in_array((int) $order->status, [3, 4], true)) {
                return false;
            }

            DeliveryAssignment::where('order_id', $order->id)
                ->where('is_current', 1)
                ->update(['is_current' => 0, 'released_at' => now()]);

            DeliveryAssignment::create([
                'order_id' => $order->id,
                'delivery_user_id' => $deliveryBoy->id,
                'assigned_by' => Auth::id(),
                'assigned_at' => now(),
                'is_current' => 1,
            ]);

            $order->save();
            $this->order = $order;

            return true;
        });

        if (!$assigned) {
            $this->addError('delivery_user_id', 'This order is not eligible for delivery assignment.');
            return;
        }
        $this->delivery_user_id = '';
        $this->loadOrderData();
        $this->dispatchBrowserEvent('alert', ['type' => 'success', 'message' => 'Delivery assignment saved.']);
    }

    private function loadOrderData()
    {
        $this->lines = OrderDetails::where('order_id', $this->order->id)->get();
        $this->payments = Payment::where('order_id', $this->order->id)->get();
        $this->deliveryBoys = User::where('user_type', User::TYPE_DELIVERY)
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();
        $this->assignmentHistory = DeliveryAssignment::with(['deliveryUser', 'assigner'])
            ->where('order_id', $this->order->id)
            ->latest('assigned_at')
            ->get();
    }
}
