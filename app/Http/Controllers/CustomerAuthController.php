<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('products.index');
        }

        return view('auth.customer-login');
    }

    public function register(): View|RedirectResponse
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('products.index');
        }

        return view('auth.customer-register');
    }

    public function storeRegistration(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:25'],
            'email' => ['required', 'email', 'max:255', 'unique:customers,email'],
            'company' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $customer = Customer::create($validated);

        Auth::guard('web')->logout();
        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->route('products.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('customer')->attempt($credentials)) {
            return back()
                ->withErrors(['email' => 'These customer sign-in details could not be verified.'])
                ->onlyInput('email');
        }

        Auth::guard('web')->logout();
        $request->session()->regenerate();

        return redirect()->route('products.index');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login.choice');
    }
}
