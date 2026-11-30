<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Customer;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerBasketTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_customer_can_add_update_and_checkout_basket_items(): void
    {
        $customer = Customer::factory()->create();
        Http::preventStrayRequests();
        Http::fake([
            'https://dummyjson.com/products/42' => Http::response([
                'id' => 42,
                'title' => 'Basket Product',
                'price' => 25.50,
            ]),
        ]);

        $addResponse = $this->actingAs($customer, 'customer')->post(route('customer.basket.store'), [
            'product_id' => 42,
            'quantity' => 2,
        ]);

        $addResponse->assertRedirect(route('customer.basket'));
        $addResponse->assertSessionHas('success', 'Added to your basket.');
        $this->assertDatabaseHas('cart_items', [
            'customer_id' => $customer->id,
            'product_id' => 42,
            'product' => 'Basket Product',
            'quantity' => 2,
            'unit_price' => 25.50,
        ]);

        $cartItem = CartItem::query()->whereBelongsTo($customer)->firstOrFail();
        $updateResponse = $this->put(route('customer.basket.update', $cartItem), ['quantity' => 3]);

        $updateResponse->assertRedirect(route('customer.basket'));
        $updateResponse->assertSessionHas('success', 'Basket quantity updated.');
        $this->get(route('customer.basket'))
            ->assertOk()
            ->assertSee('Basket Product')
            ->assertSee('76.50');

        $checkoutResponse = $this->post(route('customer.basket.checkout'));

        $checkoutResponse->assertRedirect(route('customer.orders'));
        $checkoutResponse->assertSessionHas('success', 'Your basket has been ordered.');
        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'product' => 'Basket Product',
            'quantity' => 3,
            'unit_price' => 25.50,
            'status' => 'New Order',
        ]);
        $this->assertDatabaseMissing('cart_items', ['id' => $cartItem->id]);
        $this->get(route('customer.orders'))->assertOk()->assertSee('Basket Product');
    }
}
