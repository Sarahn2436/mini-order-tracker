@extends('layouts.app')

@section('title', 'My Orders')

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1>My Orders</h1>
                <p class="empty-state">Orders placed from your customer account.</p>
            </div>
            <a class="button button-primary" href="{{ route('products.index') }}">Browse Products</a>
        </div>

        @if (session()->has('success'))
            <p class="notice-success" role="status">{{ session('success') }}</p>
        @endif

        <section class="surface" aria-label="Your order history">
            @if ($orders->isEmpty())
                <p class="surface-body empty-state">You have not placed any orders yet.</p>
            @else
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order Number</th>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Status</th>
                                <th>Placed</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                <tr>
                                    <td>{{ $order->order_number }}</td>
                                    <td>{{ $order->product }}</td>
                                    <td>{{ $order->quantity }}</td>
                                    <td>{{ number_format((float) $order->unit_price, 2) }}</td>
                                    <td>{{ $order->status }}</td>
                                    <td>{{ $order->created_at?->format('M j, Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($orders->hasPages())
            <nav class="pagination" aria-label="Your order pages">
                @if ($orders->previousPageUrl())
                    <a href="{{ $orders->previousPageUrl() }}">Previous</a>
                @endif
                <span>Page {{ $orders->currentPage() }} of {{ $orders->lastPage() }}</span>
                @if ($orders->nextPageUrl())
                    <a href="{{ $orders->nextPageUrl() }}">Next</a>
                @endif
            </nav>
        @endif
    </div>
@endsection
