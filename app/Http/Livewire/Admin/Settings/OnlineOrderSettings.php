<?php

namespace App\Http\Livewire\Admin\Settings;

use App\Models\OnlineOrderSetting as OnlineOrderSettingModel;
use Carbon\Carbon;
use Livewire\Component;

class OnlineOrderSettings extends Component
{
    protected $listeners = [
        'serviceCenterPicked' => 'setCenterCoordinates',
    ];

    public $enabled = false;
    public $center_name;
    public $center_address;
    public $center_latitude;
    public $center_longitude;
    public $service_radius_km;
    public $minimum_order_amount = 0;
    public $pickup_available = false;
    public $delivery_available = false;
    public $delivery_charge = 0;
    public $free_delivery_threshold;
    public $order_days = [];
    public $opens_at;
    public $closes_at;

    public function mount()
    {
        $settings = OnlineOrderSettingModel::current();
        if (!$settings) {
            $settings = OnlineOrderSettingModel::create([
                'scope' => 'main',
                'order_days' => [1, 2, 3, 4, 5, 6, 7],
            ]);
        }

        foreach (array_keys($this->propertiesForSettings()) as $property) {
            $this->$property = $settings->$property;
        }
        $this->opens_at = $settings->opens_at ? substr($settings->opens_at, 0, 5) : '';
        $this->closes_at = $settings->closes_at ? substr($settings->closes_at, 0, 5) : '';
        $this->order_days = $settings->order_days ?: [1, 2, 3, 4, 5, 6, 7];
    }

    public function render()
    {
        return view('livewire.admin.settings.online-order-settings')->layout('layouts.app');
    }

    public function setCenterCoordinates($latitude, $longitude)
    {
        $this->center_latitude = $latitude;
        $this->center_longitude = $longitude;
    }

    public function save()
    {
        $validated = $this->validate([
            'enabled' => 'boolean',
            'center_name' => 'required_if:enabled,1|nullable|string|max:255',
            'center_address' => 'nullable|string|max:2000',
            'center_latitude' => 'required_if:enabled,1|nullable|numeric|between:-90,90',
            'center_longitude' => 'required_if:enabled,1|nullable|numeric|between:-180,180',
            'service_radius_km' => 'required_if:enabled,1|nullable|numeric|gt:0|max:1000',
            'minimum_order_amount' => 'required|numeric|min:0',
            'pickup_available' => 'boolean',
            'delivery_available' => 'boolean',
            'delivery_charge' => 'required|numeric|min:0',
            'free_delivery_threshold' => 'nullable|numeric|min:0',
            'order_days' => 'required_if:enabled,1|array|min:1',
            'order_days.*' => 'integer|between:1,7',
            'opens_at' => 'nullable|date_format:H:i',
            'closes_at' => 'nullable|date_format:H:i',
        ]);

        if ($validated['enabled'] && !$validated['pickup_available'] && !$validated['delivery_available']) {
            $this->addError('delivery_available', 'Enable pickup or delivery before enabling online orders.');
            return;
        }

        if (($validated['opens_at'] && !$validated['closes_at']) || (!$validated['opens_at'] && $validated['closes_at'])) {
            $this->addError('closes_at', 'Set both opening and closing times, or leave both blank for all-day ordering.');
            return;
        }

        if ($validated['opens_at'] && $validated['closes_at']
            && $validated['opens_at'] >= $validated['closes_at']) {
            $this->addError('closes_at', 'Closing time must be later than opening time.');
            return;
        }

        $settings = OnlineOrderSettingModel::current();
        if (!$settings) {
            $settings = new OnlineOrderSettingModel(['scope' => 'main']);
        }

        $validated['opens_at'] = $validated['opens_at']
            ? Carbon::createFromFormat('H:i', $validated['opens_at'])->format('H:i:s')
            : null;
        $validated['closes_at'] = $validated['closes_at']
            ? Carbon::createFromFormat('H:i', $validated['closes_at'])->format('H:i:s')
            : null;
        $settings->fill($validated);
        $settings->scope = 'main';
        $settings->save();

        $this->dispatchBrowserEvent('alert', [
            'type' => 'success',
            'message' => 'Online ordering settings saved.',
        ]);
    }

    private function propertiesForSettings()
    {
        return [
            'enabled' => true,
            'center_name' => true,
            'center_address' => true,
            'center_latitude' => true,
            'center_longitude' => true,
            'service_radius_km' => true,
            'minimum_order_amount' => true,
            'pickup_available' => true,
            'delivery_available' => true,
            'delivery_charge' => true,
            'free_delivery_threshold' => true,
        ];
    }
}
