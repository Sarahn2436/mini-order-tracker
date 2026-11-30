@extends('layouts.app')

@section('title', 'Create Customer Account')

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1>Create Customer Account</h1>
                <p class="empty-state">Create an account to browse products and place orders.</p>
            </div>
        </div>

        <section class="surface">
            <form class="page-stack surface-body" action="{{ route('customer.register.store') }}" method="POST">
                @csrf

                <div class="form-field">
                    <label for="name">Name</label>
                    <input class="form-control" id="name" name="name" type="text" value="{{ old('name') }}"
                        autocomplete="name" maxlength="25" required autofocus>
                    @error('name')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-field">
                    <label for="email">Email</label>
                    <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}"
                        autocomplete="email" required>
                    @error('email')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-field">
                    <label for="company">Company <span class="empty-state">(optional)</span></label>
                    <input class="form-control" id="company" name="company" type="text" value="{{ old('company') }}"
                        maxlength="50">
                    @error('company')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-field">
                    <label for="password">Password</label>
                    <input class="form-control" id="password" name="password" type="password"
                        autocomplete="new-password" minlength="8" required>
                    @error('password')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-field">
                    <label for="password_confirmation">Confirm Password</label>
                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password"
                        autocomplete="new-password" minlength="8" required>
                </div>

                <div class="form-actions">
                    <button class="button button-primary" type="submit">Create Customer Account</button>
                    <a class="button button-secondary" href="{{ route('customer.login') }}">Back to Customer Log In</a>
                </div>
            </form>
        </section>
    </div>
@endsection
