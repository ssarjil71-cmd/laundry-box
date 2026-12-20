<?php

namespace App\Http\Livewire\Online;

use App\Models\OnlineOrderSetting;
use App\Models\Service;
use App\Services\OnlineCart;
use App\Services\ServiceArea;
use Livewire\Component;

class Shop extends Component
{
    public $search = '';

    public function render()
    {
        $settings = OnlineOrderSetting::current();
        $services = Service::with(['serviceDetails.serviceType'])
            ->where('is_active', 1)
            ->when($this->search !== '', function ($query) {
                $query->where('service_name', 'like', '%'.$this->search.'%');
            })
            ->latest()
            ->get()
            ->map(function ($service) {
                $service->setRelation(
                    'serviceDetails',
                    $service->serviceDetails->filter(function ($detail) {
                        return $detail->serviceType && (int) $detail->serviceType->is_active === 1;
                    })
                );
                return $service;
            })
            ->filter(function ($service) {
                return $service->serviceDetails->isNotEmpty();
            });

        return view('livewire.online.shop', [
            'services' => $services,
            'settings' => $settings,
            'orderingAvailable' => $settings
                ? app(ServiceArea::class)->orderingIsAvailable($settings)
                : false,
            'cartCount' => app(OnlineCart::class)->lines()->sum('quantity'),
        ])->layout('layouts.public');
    }

    public function addToCart($serviceDetailId)
    {
        $settings = OnlineOrderSetting::current();
        if (!$settings || !app(ServiceArea::class)->orderingIsAvailable($settings)) {
            $this->addError('cart', 'Online ordering is currently unavailable.');
            return;
        }

        $detail = \App\Models\ServiceDetail::with(['service', 'serviceType'])
            ->whereKey($serviceDetailId)
            ->whereHas('service', function ($query) {
                $query->where('is_active', 1);
            })
            ->whereHas('serviceType', function ($query) {
                $query->where('is_active', 1);
            })
            ->first();

        if (!$detail) {
            $this->addError('cart', 'That service is no longer available.');
            return;
        }

        $cart = session(OnlineCart::SESSION_KEY, []);
        $cart[$detail->id] = min(999, (float) ($cart[$detail->id] ?? 0) + 1);
        session([OnlineCart::SESSION_KEY => $cart]);
        $this->dispatchBrowserEvent('alert', ['type' => 'success', 'message' => 'Service added to cart.']);
    }
}
