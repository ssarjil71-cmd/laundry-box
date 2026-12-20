<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\OnlineOrderSetting;
use App\Models\Order;
use App\Models\OrderDetails;
use App\Models\ServiceDetail;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class OnlineOrderCreator
{
    public function place(Customer $customer, array $checkout, $idempotencyToken)
    {
        return DB::transaction(function () use ($customer, $checkout, $idempotencyToken) {
            $existing = Order::where('online_order_token', $idempotencyToken)->lockForUpdate()->first();
            if ($existing) {
                return $existing;
            }

            $settings = OnlineOrderSetting::current();
            if (!$settings || !app(ServiceArea::class)->orderingIsAvailable($settings)) {
                throw new RuntimeException('Online ordering is currently unavailable.');
            }

            $isDelivery = $checkout['fulfilment'] === 'delivery';
            if (($isDelivery && !$settings->delivery_available)
                || (!$isDelivery && !$settings->pickup_available)) {
                throw new RuntimeException('That pickup or delivery option is no longer available.');
            }

            $distance = app(ServiceArea::class)->distanceInKilometers(
                $checkout['latitude'],
                $checkout['longitude'],
                $settings->center_latitude,
                $settings->center_longitude
            );
            if ($distance > (float) $settings->service_radius_km) {
                throw new RuntimeException('Sorry, online ordering is currently available only within '
                    .(float) $settings->service_radius_km.' km of our service area.');
            }

            $cart = app(OnlineCart::class);
            $lines = $cart->lines();
            if ($lines->isEmpty()) {
                throw new RuntimeException('Your cart is empty or contains services that are no longer available.');
            }

            $subtotal = 0;
            $validatedLines = collect();
            foreach ($lines as $line) {
                $detail = ServiceDetail::with(['service', 'serviceType'])
                    ->whereKey($line['detail']->id)
                    ->whereHas('service', function ($query) {
                        $query->where('is_active', 1);
                    })
                    ->whereHas('serviceType', function ($query) {
                        $query->where('is_active', 1);
                    })
                    ->lockForUpdate()
                    ->first();

                if (!$detail) {
                    throw new RuntimeException('A service in your cart is no longer available.');
                }

                $quantity = (float) $line['quantity'];
                if ($quantity < 0.1 || $quantity > 999
                    || (stripos($detail->serviceType->service_type_name, 'kg') === false
                        && floor($quantity) !== $quantity)) {
                    throw new RuntimeException('One of the service quantities is invalid.');
                }

                $lineTotal = round((float) $detail->service_price * $quantity, 2);
                $subtotal += $lineTotal;
                $validatedLines->push([
                    'detail' => $detail,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal,
                ]);
            }
            $subtotal = round($subtotal, 2);

            if ($subtotal < (float) $settings->minimum_order_amount) {
                throw new RuntimeException('The minimum order amount is '
                    .number_format((float) $settings->minimum_order_amount, 2).'.');
            }

            $deliveryCharge = 0;
            if ($isDelivery) {
                $freeThreshold = $settings->free_delivery_threshold;
                if ($freeThreshold === null || $subtotal < (float) $freeThreshold) {
                    $deliveryCharge = (float) $settings->delivery_charge;
                }
            }

            $taxPercentage = (float) getTaxPercentage();
            $taxableTotal = round($subtotal + $deliveryCharge, 2);
            $taxAmount = round($taxableTotal * $taxPercentage / 100, 2);
            $total = round($taxableTotal + $taxAmount, 2);
            $address = trim($checkout['address']);
            $area = trim($checkout['area']);
            $landmark = trim((string) $checkout['landmark']);
            $fullAddress = implode(', ', array_filter([$address, $area, $landmark]));
            $centerAddress = trim(implode(', ', array_filter([
                $settings->center_name,
                $settings->center_address,
            ])));
            $number = $this->nextOrderNumber();

            $order = Order::create([
                'order_number' => $number,
                'customer_id' => $customer->id,
                'customer_name' => $checkout['name'],
                'phone_number' => $checkout['phone'],
                'order_date' => Carbon::now(),
                'delivery_date' => $checkout['delivery_date'],
                'sub_total' => $subtotal,
                'addon_total' => 0,
                'discount' => 0,
                'tax_percentage' => $taxPercentage,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'note' => 'Online order',
                'status' => 0,
                'order_type' => 1,
                'created_by' => $customer->user_id,
                'financial_year_id' => getFinancialYearId() ?: null,
                'order_source' => 'online',
                'online_order_token' => $idempotencyToken,
                'online_review_status' => 'pending',
                'payment_status' => 'pending',
                'payment_method' => $checkout['payment_method'],
                'delivery_status' => $isDelivery ? 'pickup_pending' : null,
                'delivery_charge' => $deliveryCharge,
                'customer_address_snapshot' => $fullAddress,
                'customer_area' => $area,
                'customer_landmark' => $landmark ?: null,
                'customer_address_type' => $checkout['address_type'],
                'customer_latitude' => $checkout['latitude'],
                'customer_longitude' => $checkout['longitude'],
                'service_center_latitude' => $settings->center_latitude,
                'service_center_longitude' => $settings->center_longitude,
                'service_distance_km' => round($distance, 3),
                'pickup_location' => $isDelivery ? $fullAddress : $centerAddress,
                'delivery_location' => $isDelivery ? $fullAddress : $centerAddress,
            ]);

            foreach ($validatedLines as $line) {
                OrderDetails::create([
                    'order_id' => $order->id,
                    'service_id' => $line['detail']->service_id,
                    'service_name' => $line['detail']->serviceType->service_type_name,
                    'service_price' => $line['detail']->service_price,
                    'service_quantity' => (string) $line['quantity'],
                    'service_detail_total' => $line['line_total'],
                ]);
            }

            $customer->name = $checkout['name'];
            $customer->phone = $checkout['phone'];
            $customer->address = $fullAddress;
            $customer->landmark = $landmark ?: null;
            $customer->address_type = $checkout['address_type'];
            $customer->latitude = $checkout['latitude'];
            $customer->longitude = $checkout['longitude'];
            $customer->save();

            return $order;
        });
    }

    private function nextOrderNumber()
    {
        do {
            $number = 'WEB-'.date('Ymd').'-'.strtoupper(Str::random(8));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
