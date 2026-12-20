<?php

namespace App\Http\Livewire\Online;

use App\Models\Customer;
use App\Models\OnlineOrderSetting;
use App\Models\Order;
use App\Services\OnlineCart;
use App\Services\OnlineOrderCreator;
use App\Services\ServiceArea;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;
use RuntimeException;

class Checkout extends Component
{
    protected $listeners = [
        'customerPointPicked' => 'setCustomerLocation',
    ];

    public $name;
    public $phone;
    public $address;
    public $area;
    public $landmark;
    public $address_type = 'Home';
    public $latitude;
    public $longitude;
    public $distanceKm;
    public $fulfilment;
    public $delivery_date;
    public $payment_method;

    public function mount()
    {
        $customer = Customer::where('user_id', Auth::id())->firstOrFail();
        $settings = OnlineOrderSetting::current();
        $this->name = $customer->name;
        $this->phone = $customer->phone;
        $this->address = $customer->address;
        $this->area = '';
        $this->landmark = $customer->landmark;
        $this->address_type = $customer->address_type ?: 'Home';
        $this->latitude = $customer->latitude;
        $this->longitude = $customer->longitude;
        $this->delivery_date = Carbon::tomorrow()->toDateString();
        $this->fulfilment = $settings && $settings->delivery_available ? 'delivery' : 'pickup';
        $this->payment_method = $this->fulfilment === 'delivery' ? 'cash_on_delivery' : 'pay_at_store';

        if ($this->latitude !== null && $this->longitude !== null && $settings) {
            $this->setCustomerLocation($this->latitude, $this->longitude);
        }

        if (!session()->has('online_checkout_token')) {
            session(['online_checkout_token' => (string) Str::uuid()]);
        }
    }

    public function render()
    {
        $cart = app(OnlineCart::class);
        $settings = OnlineOrderSetting::current();
        $subtotal = $cart->subtotal();
        $deliveryCharge = 0;
        if ($this->fulfilment === 'delivery' && $settings) {
            $threshold = $settings->free_delivery_threshold;
            if ($threshold === null || $subtotal < (float) $threshold) {
                $deliveryCharge = (float) $settings->delivery_charge;
            }
        }
        $tax = round(($subtotal + $deliveryCharge) * (float) getTaxPercentage() / 100, 2);

        return view('livewire.online.checkout', [
            'lines' => $cart->lines(),
            'subtotal' => $subtotal,
            'deliveryCharge' => $deliveryCharge,
            'tax' => $tax,
            'total' => round($subtotal + $deliveryCharge + $tax, 2),
            'settings' => $settings,
            'centerPoint' => $settings && $settings->center_latitude !== null
                ? [(float) $settings->center_latitude, (float) $settings->center_longitude]
                : null,
        ])->layout('layouts.public');
    }

    public function updatedFulfilment($value)
    {
        $this->payment_method = $value === 'delivery' ? 'cash_on_delivery' : 'pay_at_store';
    }

    public function setCustomerLocation($latitude, $longitude)
    {
        if (!is_numeric($latitude) || !is_numeric($longitude)
            || (float) $latitude < -90 || (float) $latitude > 90
            || (float) $longitude < -180 || (float) $longitude > 180) {
            $this->addError('location', 'Choose a valid map location.');
            return;
        }

        $this->latitude = (float) $latitude;
        $this->longitude = (float) $longitude;
        $settings = OnlineOrderSetting::current();
        if ($settings && $settings->center_latitude !== null && $settings->center_longitude !== null) {
            $this->distanceKm = round(app(ServiceArea::class)->distanceInKilometers(
                $this->latitude,
                $this->longitude,
                $settings->center_latitude,
                $settings->center_longitude
            ), 2);
            $this->resetErrorBag('location');
        }
    }

    public function calculateDistance()
    {
        $validated = $this->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);
        $this->setCustomerLocation($validated['latitude'], $validated['longitude']);
    }

    public function placeOrder()
    {
        $validated = $this->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:40',
            'address' => 'required|string|max:2000',
            'area' => 'required|string|max:255',
            'landmark' => 'nullable|string|max:255',
            'address_type' => 'required|in:Home,Office,Other',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'fulfilment' => 'required|in:pickup,delivery',
            'delivery_date' => 'required|date|after_or_equal:today',
            'payment_method' => 'required|in:pay_at_store,cash_on_delivery',
        ]);

        $settings = OnlineOrderSetting::current();
        if (!$settings || !app(ServiceArea::class)->orderingIsAvailable($settings)) {
            $this->addError('checkout', 'Online ordering is currently unavailable.');
            return;
        }
        if (($validated['fulfilment'] === 'delivery' && !$settings->delivery_available)
            || ($validated['fulfilment'] === 'pickup' && !$settings->pickup_available)) {
            $this->addError('fulfilment', 'That pickup or delivery option is unavailable.');
            return;
        }
        if (($validated['fulfilment'] === 'delivery' && $validated['payment_method'] !== 'cash_on_delivery')
            || ($validated['fulfilment'] === 'pickup' && $validated['payment_method'] !== 'pay_at_store')) {
            $this->addError('payment_method', 'Choose the available payment method for your fulfilment option.');
            return;
        }

        $distance = app(ServiceArea::class)->distanceInKilometers(
            $validated['latitude'],
            $validated['longitude'],
            $settings->center_latitude,
            $settings->center_longitude
        );
        if ($distance > (float) $settings->service_radius_km) {
            $this->addError('location', 'Sorry, online ordering is currently available only within '
                .(float) $settings->service_radius_km.' km of our service area.');
            return;
        }

        $customer = Customer::where('user_id', Auth::id())->firstOrFail();
        $token = session('online_checkout_token');
        if (!$token) {
            $token = (string) Str::uuid();
            session(['online_checkout_token' => $token]);
        }

        try {
            $order = app(OnlineOrderCreator::class)->place($customer, $validated, $token);
        } catch (RuntimeException $exception) {
            $this->addError('checkout', $exception->getMessage());
            return;
        } catch (QueryException $exception) {
            $existing = Order::where('online_order_token', $token)->first();
            if (!$existing) {
                throw $exception;
            }
            $order = $existing;
        }

        app(OnlineCart::class)->clear();
        session()->forget('online_checkout_token');

        $smsError = sendOrderCreateSMS($order->id, $customer->id);
        if ($smsError) {
            $this->dispatchBrowserEvent('alert', [
                'type' => 'error',
                'title' => 'SMS notification',
                'message' => 'Your order was placed, but the SMS could not be sent.',
            ]);
        }

        return redirect()->route('customer.orders.show', $order->id);
    }
}
