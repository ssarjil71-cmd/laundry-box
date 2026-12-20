<?php

namespace App\Http\Livewire\Delivery;

use App\Models\DeliveryAssignment;
use App\Models\Order;
use App\Models\OrderDetails as OrderLine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class OrderDetails extends Component
{
    public $order;
    public $lines;

    public function mount($id)
    {
        $this->loadAssignedOrder($id);
        $this->lines = OrderLine::where('order_id', $this->order->id)->get();
    }

    public function render()
    {
        return view('livewire.delivery.order-details')->layout('layouts.public');
    }

    public function updateStatus($status)
    {
        $orderId = $this->order->id;
        $transitions = [
            'assigned' => ['pickup_pending'],
            'pickup_pending' => ['picked_up'],
            'picked_up' => ['delivered_to_laundry'],
            'ready_for_delivery' => ['out_for_delivery'],
            'out_for_delivery' => ['delivered'],
        ];
        $order = DB::transaction(function () use ($orderId, $status, $transitions) {
            $assignment = DeliveryAssignment::where('order_id', $orderId)
                ->where('delivery_user_id', Auth::id())
                ->where('is_current', 1)
                ->lockForUpdate()
                ->firstOrFail();
            $order = Order::where('id', $assignment->order_id)
                ->where('order_source', 'online')
                ->lockForUpdate()
                ->firstOrFail();

            if (!isset($transitions[$order->delivery_status])
                || !in_array($status, $transitions[$order->delivery_status], true)) {
                return null;
            }

            $order->delivery_status = $status;
            if ($status === 'delivered_to_laundry') {
                $order->status = 1;
            } elseif ($status === 'delivered') {
                $order->status = 3;
                $assignment->is_current = 0;
                $assignment->released_at = now();
                $assignment->save();
            }
            $order->save();

            return $order;
        });

        if (!$order) {
            $this->addError('status', 'That delivery status transition is not allowed.');
            return;
        }
        $this->order = $order;

        if ($status === 'delivered_to_laundry' || $status === 'delivered') {
            $smsError = sendOrderStatusChangeSMS($this->order->id, $this->order->status);
            if ($smsError) {
                $this->dispatchBrowserEvent('alert', [
                    'type' => 'error',
                    'title' => 'SMS notification',
                    'message' => 'Delivery status was updated, but the SMS could not be sent.',
                ]);
            }
        }
        $this->order->refresh();
        $this->dispatchBrowserEvent('alert', ['type' => 'success', 'message' => 'Delivery status updated.']);
    }

    private function loadAssignedOrder($id)
    {
        $assignment = DeliveryAssignment::where('order_id', $id)
            ->where('delivery_user_id', Auth::id())
            ->where('is_current', 1)
            ->firstOrFail();
        $this->order = Order::where('id', $assignment->order_id)
            ->where('order_source', 'online')
            ->firstOrFail();
    }
}
