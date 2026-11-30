@extends('layouts.app')

@section('title', 'Customer Log In')

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1>Log in as customer</h1>
                <p class="empty-state">Use the sign-in details provided by your administrator.</p>
            </div>
        </div>

        <section class="surface">
            <form class="page-stack surface-body" action="{{ route('customer.login.store') }}" method="POST">
                @csrf

                <div class="form-field">
                    <label for="email">Email</label>
                    <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}"
                        autocomplete="username" required autofocus>
                    @error('email')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-field">
                    <label for="password">Password</label>
                    <input class="form-control" id="password" name="password" type="password"
                        autocomplete="current-password" required>
                    @error('password')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-actions">
                    <button class="button button-primary" type="submit">Log In</button>
                    <a class="button button-secondary" href="{{ route('customer.register') }}">Create Account</a>
                    <a class="button button-secondary" href="{{ route('login.choice') }}">Back</a>
                </div>
            </form>
        </section>
    </div>
@endsection
