<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\SupportMessage;
use Illuminate\Database\Seeder;

class SupportMessageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customer = Customer::query()->first() ?? Customer::factory()->create();

        if ($customer->supportMessages()->exists()) {
            return;
        }

        SupportMessage::factory()->for($customer)->state([
            'sender' => 'customer',
            'body' => 'Hi, can you help me with an order?',
        ])->create();

        SupportMessage::factory()->for($customer)->state([
            'sender' => 'admin',
            'body' => 'Of course. What do you need help with?',
        ])->create();
    }
}
