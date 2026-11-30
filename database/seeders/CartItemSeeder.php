<?php

namespace Database\Seeders;

use App\Models\CartItem;
use App\Models\Customer;
use Illuminate\Database\Seeder;

class CartItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customer = Customer::query()->first() ?? Customer::factory()->create();

        if ($customer->basketItems()->exists()) {
            return;
        }

        CartItem::factory()->for($customer)->count(3)->create();
    }
}
