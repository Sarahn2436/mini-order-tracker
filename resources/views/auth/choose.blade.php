@extends('layouts.app')

@section('title', 'Choose Sign-In')

@push('styles')
    <style>
        .account-choice-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 18rem), 1fr));
            gap: 1rem;
        }

        .account-choice-card {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }

        .account-choice-card .empty-state {
            flex: 1;
        }
    </style>
@endpush

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1>Log in as an admin or customer</h1>
                <p class="empty-state">Choose the account type you want to use.</p>
            </div>
        </div>

        <section class="account-choice-grid" aria-label="Choose account type">
            <article class="surface surface-body account-choice-card">
                <h2>Admin</h2>
                <p class="empty-state">Manage customers, products, and all orders.</p>
                <a class="button button-primary" href="{{ route('login') }}">Log in as admin</a>
                <a class="button button-secondary" href="{{ route('register') }}">Create admin account</a>
            </article>

            <article class="surface surface-body account-choice-card">
                <h2>Customer</h2>
                <p class="empty-state">Browse products, place orders, and view your orders.</p>
                <a class="button button-primary" href="{{ route('customer.login') }}">Log in as customer</a>
                <a class="button button-secondary" href="{{ route('customer.register') }}">Create customer account</a>
            </article>
        </section>
    </div>
@endsection
