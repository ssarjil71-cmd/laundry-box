<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Console\Command;

class DemoSetup extends Command
{
    protected $signature = 'demo:setup';

    protected $description = 'Create or verify the Laundry Box demo environment';

    public function handle()
    {
        app(DemoDataSeeder::class)->run();

        $this->info('Demo setup completed. Existing non-demo records were not modified.');
        $this->line('Demo accounts: '.User::whereIn('email', [
            'admin@demo.com',
            'cashier1@demo.com',
            'cashier2@demo.com',
            'laundrystaff@demo.com',
        ])->count());
        $this->line('Demo customers: '.Customer::where('name', 'like', 'DEMO - %')->count());
        $this->line('Demo services: '.Service::where('service_name', 'like', 'DEMO - %')->count());
        $this->line('Demo orders: '.Order::where('order_number', 'like', 'DEMO-%')->count());
        $this->line('Demo expenses: '.Expense::where('note', 'like', 'DEMO SETUP:%')->count());

        return 0;
    }
}
