<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Order;
use App\Models\OrderAddonDetail;
use App\Models\OrderDetails;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceDetail;
use App\Models\ServiceType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    private $demoPassword = 'Demo@123';

    public function run()
    {
        DB::transaction(function () {
            $users = $this->seedUsers();
            $customers = $this->seedCustomers($users['admin']->id);
            $units = $this->seedServiceTypes();
            $services = $this->seedServices($units);
            $addons = $this->seedAddons();
            $categories = $this->seedExpenseCategories($users['admin']->id);

            $this->seedOrders($users, $customers, $services, $addons);
            $this->seedExpenses($users, $categories);
        });
    }

    private function seedUsers()
    {
        $admin = $this->ensureUser('Demo Admin', 'admin@demo.com', 1, null);

        return [
            'admin' => $admin,
            'staff' => [
                $this->ensureUser('Demo Cashier 1', 'cashier1@demo.com', 2, $admin->id),
                $this->ensureUser('Demo Cashier 2', 'cashier2@demo.com', 2, $admin->id),
                $this->ensureUser('Demo Laundry Staff', 'laundrystaff@demo.com', 2, $admin->id),
            ],
        ];
    }

    private function ensureUser($name, $email, $userType, $createdBy)
    {
        $user = User::where('email', $email)->first();

        if ($user) {
            if ($user->name !== $name
                || (int) $user->user_type !== $userType
                || (int) $user->is_active !== 1
                || !Hash::check($this->demoPassword, $user->password)) {
                throw new RuntimeException('A reserved demo email is already in use with conflicting account data: '.$email.'.');
            }

            return $user;
        }

        $user = new User();
        $user->email = $email;
        $user->name = $name;
        $user->password = Hash::make($this->demoPassword);
        $user->user_type = $userType;
        $user->is_active = 1;
        $user->created_by = $createdBy;
        $user->save();

        return $user;
    }

    private function seedCustomers($createdBy)
    {
        $customers = [];
        $records = [
            ['Aarav Mehta', '9000001001', 'Chennai'],
            ['Diya Nair', '9000001002', 'Kochi'],
            ['Ishaan Rao', '9000001003', 'Bengaluru'],
            ['Meera Iyer', '9000001004', 'Coimbatore'],
            ['Kabir Shah', '9000001005', 'Mumbai'],
            ['Anaya Das', '9000001006', 'Kolkata'],
            ['Vivaan Menon', '9000001007', 'Thiruvananthapuram'],
            ['Saanvi Reddy', '9000001008', 'Hyderabad'],
            ['Arjun Kapoor', '9000001009', 'Pune'],
            ['Tara Joshi', '9000001010', 'Jaipur'],
            ['Reyansh Pillai', '9000001011', 'Kozhikode'],
            ['Ira Banerjee', '9000001012', 'Bhubaneswar'],
            ['Advait Kulkarni', '9000001013', 'Nagpur'],
            ['Myra Thomas', '9000001014', 'Madurai'],
            ['Krish Bhat', '9000001015', 'Mysuru'],
        ];

        foreach ($records as $index => $record) {
            $name = 'DEMO - '.$record[0];
            $phone = $record[1];
            $email = sprintf('demo.customer%02d@example.test', $index + 1);
            $customer = Customer::where('email', $email)->first();

            if ($customer && ($customer->name !== $name || $customer->phone !== $phone)) {
                throw new RuntimeException('Refusing to overwrite a non-demo customer using '.$email.'.');
            }

            if (!$customer && Customer::where('phone', $phone)->exists()) {
                throw new RuntimeException('Refusing to reuse an existing customer phone number: '.$phone.'.');
            }

            if (!$customer) {
                $createdAt = Carbon::today()->subDays($index);
                $customer = Customer::create([
                    'name' => $name,
                    'phone' => $phone,
                    'email' => $email,
                    'address' => 'Demo Lane '.($index + 1).', Sample Nagar, '.$record[2],
                    'is_active' => 1,
                    'created_by' => $createdBy,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }

            $customers[] = $customer;
        }

        return $customers;
    }

    private function seedServiceTypes()
    {
        $units = [];

        foreach (['Per KG', 'Per Piece', 'Per Pair'] as $name) {
            $unit = ServiceType::where('service_type_name', $name)->first();

            if (!$unit) {
                $unit = ServiceType::create([
                    'service_type_name' => $name,
                    'is_active' => 1,
                ]);
            } elseif ((int) $unit->is_active !== 1) {
                throw new RuntimeException('The existing service type is inactive: '.$name.'.');
            }

            $units[$name] = $unit;
        }

        return $units;
    }

    private function seedServices($units)
    {
        $catalog = [
            ['Wash & Fold', 'Per KG', 80, 'tshirt.png'],
            ['Wash & Iron', 'Per KG', 120, 'shirt.png'],
            ['Premium Wash', 'Per KG', 150, 'sweater.png'],
            ['Steam Iron', 'Per Piece', 40, 'blazer.png'],
            ['Shirt Laundry', 'Per Piece', 60, 'shirt.png'],
            ['Trouser Laundry', 'Per Piece', 80, 'pants.png'],
            ['Dry Cleaning - Shirt', 'Per Piece', 120, 'shirt.png'],
            ['Dry Cleaning - Suit', 'Per Piece', 350, 'full-suit.png'],
            ['Saree Dry Cleaning', 'Per Piece', 250, 'woman-clothes.png'],
            ['Blanket Cleaning', 'Per Piece', 300, 'bed-sheets.png'],
            ['Curtain Cleaning', 'Per Piece', 200, 'bed-sheets.png'],
            ['Shoe Cleaning', 'Per Pair', 250, 'shoes.png'],
        ];
        $services = [];

        foreach ($catalog as $item) {
            $serviceName = 'DEMO - '.$item[0];
            $matches = Service::where('service_name', $serviceName)->get();

            if ($matches->count() > 1) {
                throw new RuntimeException('Duplicate demo service name found: '.$serviceName.'.');
            }

            $service = $matches->first();

            if (!$service) {
                $service = Service::create([
                    'service_name' => $serviceName,
                    'icon' => $item[3],
                    'is_active' => 1,
                ]);
            } elseif ((int) $service->is_active !== 1) {
                $service->is_active = 1;
                $service->save();
            }

            $unit = $units[$item[1]];
            $details = ServiceDetail::where('service_id', $service->id)
                ->where('service_type_id', $unit->id)
                ->get();

            if ($details->count() > 1) {
                throw new RuntimeException('Duplicate demo pricing row found for '.$serviceName.'.');
            }

            $detail = $details->first();
            if (!$detail) {
                $detail = ServiceDetail::create([
                    'service_id' => $service->id,
                    'service_type_id' => $unit->id,
                    'service_price' => $item[2],
                ]);
            } elseif (round((float) $detail->service_price, 2) !== round((float) $item[2], 2)) {
                throw new RuntimeException('Demo service price conflict found for '.$serviceName.'.');
            }

            $services[] = [
                'service' => $service,
                'unit' => $unit,
                'price' => (float) $item[2],
            ];
        }

        return $services;
    }

    private function seedAddons()
    {
        $addons = [];
        $records = [
            ['DEMO - Stain Treatment', 50],
            ['DEMO - Express Service', 100],
        ];

        foreach ($records as $record) {
            $addon = Addon::where('addon_name', $record[0])->first();

            if ($addon && round((float) $addon->addon_price, 2) !== round((float) $record[1], 2)) {
                throw new RuntimeException('Demo add-on price conflict found for '.$record[0].'.');
            }

            if (!$addon) {
                $addon = Addon::create([
                    'addon_name' => $record[0],
                    'addon_price' => $record[1],
                    'is_active' => 1,
                ]);
            } elseif ((int) $addon->is_active !== 1) {
                $addon->is_active = 1;
                $addon->save();
            }

            $addons[] = $addon;
        }

        return $addons;
    }

    private function seedOrders($users, $customers, $services, $addons)
    {
        $statuses = [
            0, 0, 0, 0,
            1, 1, 1, 1,
            2, 2, 2, 2,
            3, 3, 3, 3,
            4, 4, 4, 4,
        ];
        $daysAgo = [0, 1, 2, 3, 0, 2, 4, 5, 0, 1, 3, 6, 0, 0, 1, 5, 2, 3, 7, 9];
        $staff = $users['staff'];
        $taxPercentage = (float) getTaxPercentage();
        $financialYearId = getFinancialYearId();
        $financialYearId = $financialYearId === '' ? null : $financialYearId;

        for ($index = 0; $index < 20; $index++) {
            $number = sprintf('DEMO-%04d', $index + 1);
            $note = sprintf('DEMO SETUP: Sample order %02d', $index + 1);
            $orderDate = Carbon::today()->subDays($daysAgo[$index])->setTime(10 + ($index % 8), 0);
            $deliveryDate = $orderDate->copy()->addDays(2);
            $status = $statuses[$index];

            if ($status === 3 && $deliveryDate->isFuture()) {
                $deliveryDate = $orderDate->copy();
            }

            $customer = $customers[$index % count($customers)];
            $creator = $index % 4 === 0 ? $users['admin'] : $staff[($index - 1) % count($staff)];
            $firstService = $services[($index * 3) % count($services)];
            $secondService = $services[(($index * 3) + 5) % count($services)];
            $lineItems = [
                [$firstService, 1 + ($index % 3)],
                [$secondService, 1 + (($index + 1) % 3)],
            ];
            $subtotal = 0;

            foreach ($lineItems as $line) {
                $subtotal += $line[0]['price'] * $line[1];
            }

            $addon = $index % 4 === 0 ? $addons[(int) (($index / 4) % count($addons))] : null;
            $addonTotal = $addon ? (float) $addon->addon_price : 0;
            $discount = $index % 5 === 0 ? 10 : 0;
            $taxableAmount = $subtotal + $addonTotal - $discount;
            $taxAmount = round($taxableAmount * $taxPercentage / 100, 2);
            $total = round($taxableAmount + $taxAmount, 2);
            $paidRatio = $status === 3 ? 1 : [0, 0.5, 1][$index % 3];
            $paidAmount = round($total * $paidRatio, 2);
            $existing = Order::where('order_number', $number)->get();

            if ($existing->count() > 1) {
                throw new RuntimeException('Duplicate demo order number found: '.$number.'.');
            }

            if ($existing->isNotEmpty()) {
                $order = $existing->first();
                $expectedAddonCount = $addon ? 1 : 0;
                $expectedPaymentCount = $paidAmount > 0 ? 1 : 0;

                if (strpos((string) $order->note, 'DEMO SETUP:') !== 0
                    || OrderDetails::where('order_id', $order->id)->count() !== 2
                    || OrderAddonDetail::where('order_id', $order->id)->count() !== $expectedAddonCount
                    || Payment::where('order_id', $order->id)->count() !== $expectedPaymentCount) {
                    throw new RuntimeException('Existing demo order is incomplete or conflicting: '.$number.'.');
                }

                continue;
            }

            $order = Order::create([
                'order_number' => $number,
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'phone_number' => $customer->phone,
                'order_date' => $orderDate,
                'delivery_date' => $deliveryDate,
                'sub_total' => round($subtotal, 2),
                'addon_total' => round($addonTotal, 2),
                'discount' => round($discount, 2),
                'tax_percentage' => $taxPercentage,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'note' => $note,
                'status' => $status,
                'order_type' => 1,
                'created_by' => $creator->id,
                'financial_year_id' => $financialYearId,
                'created_at' => $orderDate,
                'updated_at' => $orderDate,
            ]);

            foreach ($lineItems as $line) {
                OrderDetails::create([
                    'order_id' => $order->id,
                    'service_id' => $line[0]['service']->id,
                    'service_name' => $line[0]['unit']->service_type_name,
                    'service_price' => $line[0]['price'],
                    'service_quantity' => (string) $line[1],
                    'service_detail_total' => round($line[0]['price'] * $line[1], 2),
                ]);
            }

            if ($addon) {
                OrderAddonDetail::create([
                    'order_id' => $order->id,
                    'addon_id' => $addon->id,
                    'addon_name' => $addon->addon_name,
                    'addon_price' => $addon->addon_price,
                ]);
            }

            if ($paidAmount > 0) {
                Payment::create([
                    'payment_date' => $orderDate,
                    'customer_id' => $customer->id,
                    'customer_name' => $customer->name,
                    'order_id' => $order->id,
                    'received_amount' => $paidAmount,
                    'payment_type' => 1 + ($index % 3),
                    'payment_note' => 'DEMO SETUP payment',
                    'created_by' => $creator->id,
                    'financial_year_id' => $financialYearId,
                    'created_at' => $orderDate,
                    'updated_at' => $orderDate,
                ]);
            }
        }
    }

    private function seedExpenseCategories($createdBy)
    {
        $records = [
            ['Electricity Bill', 2],
            ['Water Bill', 2],
            ['Detergent Purchase', 1],
            ['Fabric Softener', 1],
            ['Packaging Materials', 1],
            ['Delivery Fuel', 1],
            ['Equipment Maintenance', 1],
            ['Rent', 2],
            ['Staff Salary', 2],
            ['Cleaning Supplies', 1],
        ];
        $categories = [];

        foreach ($records as $record) {
            $name = 'DEMO - '.$record[0];
            $category = ExpenseCategory::where('expense_category_name', $name)->first();

            if ($category && (int) $category->expense_category_type !== $record[1]) {
                throw new RuntimeException('Demo expense category type conflict found for '.$name.'.');
            }

            if (!$category) {
                $category = new ExpenseCategory();
                $category->expense_category_name = $name;
                $category->expense_category_type = $record[1];
                $category->created_by = $createdBy;
                $category->save();
            }

            $categories[] = $category;
        }

        return $categories;
    }

    private function seedExpenses($users, $categories)
    {
        $records = [
            ['Electricity Bill', 4500, 0, 1],
            ['Water Bill', 1200, 1, 2],
            ['Detergent Purchase', 3800, 2, 3],
            ['Fabric Softener', 950, 3, 1],
            ['Packaging Materials', 620, 4, 2],
            ['Delivery Fuel', 1700, 5, 3],
            ['Equipment Maintenance', 2400, 6, 1],
            ['Rent', 12000, 7, 2],
            ['Staff Salary', 18000, 8, 1],
            ['Cleaning Supplies', 850, 9, 3],
        ];
        $creators = array_merge([$users['admin']], $users['staff']);

        foreach ($records as $index => $record) {
            $date = Carbon::today()->subDays($index);
            $note = sprintf('DEMO SETUP: Expense %02d - %s', $index + 1, $record[0]);
            $category = $categories[$record[2]];
            $matches = Expense::where('note', $note)->get();

            if ($matches->count() > 1) {
                throw new RuntimeException('Duplicate demo expense marker found: '.$note.'.');
            }

            if ($matches->isNotEmpty()) {
                $expense = $matches->first();
                if ((int) $expense->expense_category_id !== (int) $category->id
                    || round((float) $expense->expense_amount, 2) !== round((float) $record[1], 2)) {
                    throw new RuntimeException('Existing demo expense is conflicting: '.$note.'.');
                }
                continue;
            }

            $expense = new Expense();
            $expense->expense_date = $date->toDateString();
            $expense->expense_category_id = $category->id;
            $expense->expense_amount = $record[1];
            $expense->payment_mode = $record[3];
            $expense->tax_included = 0;
            $expense->tax_percentage = 0;
            $expense->note = $note;
            $financialYearId = getFinancialYearId();
            $expense->financial_year_id = $financialYearId === '' ? null : $financialYearId;
            $expense->created_by = $creators[$index % count($creators)]->id;
            $expense->created_at = $date;
            $expense->updated_at = $date;
            $expense->save();
        }
    }
}
