@extends('layouts.app')

@section('title', 'My Basket')

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1>My Basket</h1>
                <p class="empty-state">Review your items before placing your order.</p>
            </div>
            <a class="button button-secondary" href="{{ route('products.index') }}">Browse Products</a>
        </div>

        @if (session()->has('success'))
            <p class="notice-success" role="status">{{ session('success') }}</p>
        @endif
        @if (session()->has('error'))
            <p class="field-error" role="alert">{{ session('error') }}</p>
        @endif

        <section class="surface" aria-label="Basket items">
            @if ($cartItems->isEmpty())
                <p class="surface-body empty-state">Your basket is empty. Browse products to add items.</p>
            @else
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Unit Price (USD)</th>
                                <th>Quantity</th>
                                <th>Line Total (USD)</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cartItems as $cartItem)
                                <tr>
                                    <td>{{ $cartItem->product }}</td>
                                    <td>{{ number_format((float) $cartItem->unit_price, 2) }}</td>
                                    <td>
                                        <form class="inline-form" action="{{ route('customer.basket.update', $cartItem) }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <label for="quantity-{{ $cartItem->id }}">Qty</label>
                                            <input class="form-control product-order-quantity" id="quantity-{{ $cartItem->id }}"
                                                type="number" name="quantity" min="1" max="100" value="{{ $cartItem->quantity }}" required>
                                            <button class="button button-secondary" type="submit">Update</button>
                                        </form>
                                    </td>
                                    <td>{{ number_format((float) $cartItem->unit_price * $cartItem->quantity, 2) }}</td>
                                    <td>
                                        <form action="{{ route('customer.basket.destroy', $cartItem) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button class="button button-danger" type="submit">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3">Subtotal</th>
                                <th>{{ number_format($subtotal, 2) }} USD</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="surface-body form-actions">
                    <form action="{{ route('customer.basket.checkout') }}" method="POST">
                        @csrf
                        <button class="button button-primary" type="submit">Place order</button>
                    </form>
                </div>
            @endif
        </section>
    </div>
@endsection
