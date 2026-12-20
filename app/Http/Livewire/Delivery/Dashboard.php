<?php

namespace App\Http\Livewire\Delivery;

use App\Models\DeliveryAssignment;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $assignments = DeliveryAssignment::with('order')
            ->where('delivery_user_id', Auth::id())
            ->where('is_current', 1)
            ->latest('assigned_at')
            ->get()
            ->filter(function ($assignment) {
                return $assignment->order && $assignment->order->order_source === 'online';
            });

        return view('livewire.delivery.dashboard', [
            'assignments' => $assignments,
        ])->layout('layouts.public');
    }
}
