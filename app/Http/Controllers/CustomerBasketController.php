<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerBasketController extends Controller
{
    public function index(): View
    {
        $customer = $this->customer();
        $cartItems = $customer->basketItems()->orderBy('product')->get();

        return view('customer.basket.index', [
            'cartItems' => $cartItems,
            'subtotal' => $cartItems->sum(fn (CartItem $item): float => (float) $item->unit_price * $item->quantity),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);
        $customer = $this->customer();

        try {
            $product = Http::acceptJson()
                ->connectTimeout(3)
                ->timeout(5)
                ->get("https://dummyjson.com/products/{$validated['product_id']}")
                ->throw()
                ->json();
        } catch (ConnectionException|RequestException) {
            return back()->with('error', 'The product could not be verified right now. Please try again.');
        }

        if (
            ! is_array($product)
            || ! isset($product['id'], $product['title'], $product['price'])
            || (int) $product['id'] !== $validated['product_id']
            || ! is_string($product['title'])
            || ! is_numeric($product['price'])
            || ! is_finite((float) $product['price'])
            || (float) $product['price'] < 0
            || (float) $product['price'] > 99999999.99
            || mb_strlen($product['title']) > 255
        ) {
            return back()->with('error', 'That product could not be found. Please choose another product.');
        }

        $cartItem = $customer->basketItems()
            ->where('product_id', $validated['product_id'])
            ->first();
        $quantity = ($cartItem?->quantity ?? 0) + $validated['quantity'];

        if ($quantity > 100) {
            return back()->with('error', 'A product can have up to 100 items in your basket.');
        }

        $customer->basketItems()->updateOrCreate(
            ['product_id' => $product['id']],
            [
                'product' => $product['title'],
                'quantity' => $quantity,
                'unit_price' => $product['price'],
            ],
        );

        return redirect()->route('customer.basket')->with('success', 'Added to your basket.');
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);
        $customer = $this->customer();
        $ownedCartItem = $customer->basketItems()->findOrFail($cartItem->getKey());
        $ownedCartItem->update(['quantity' => $validated['quantity']]);

        return redirect()->route('customer.basket')->with('success', 'Basket quantity updated.');
    }

    public function destroy(CartItem $cartItem): RedirectResponse
    {
        $customer = $this->customer();
        $customer->basketItems()->findOrFail($cartItem->getKey())->delete();

        return redirect()->route('customer.basket')->with('success', 'Item removed from your basket.');
    }

    public function checkout(): RedirectResponse
    {
        $customer = $this->customer();
        $orderCount = DB::transaction(function () use ($customer): int {
            $cartItems = $customer->basketItems()->lockForUpdate()->get();

            foreach ($cartItems as $cartItem) {
                Order::create([
                    'customer_id' => $customer->id,
                    'order_number' => $this->newOrderNumber(),
                    'product' => $cartItem->product,
                    'quantity' => $cartItem->quantity,
                    'unit_price' => $cartItem->unit_price,
                    'status' => 'New Order',
                ]);

                $cartItem->delete();
            }

            return $cartItems->count();
        });

        if ($orderCount === 0) {
            return redirect()->route('customer.basket')->with('error', 'Your basket is empty.');
        }

        return redirect()->route('customer.orders')->with('success', 'Your basket has been ordered.');
    }

    private function customer(): Customer
    {
        $customer = Auth::guard('customer')->user();
        abort_unless($customer instanceof Customer, 403);

        return $customer;
    }

    private function newOrderNumber(): string
    {
        do {
            $orderNumber = 'ORD-'.Str::upper(Str::random(8));
        } while (Order::query()->where('order_number', $orderNumber)->exists());

        return $orderNumber;
    }
}
