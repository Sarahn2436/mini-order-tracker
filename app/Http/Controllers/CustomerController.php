<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = trim($validated['search'] ?? '');

        $customers = Customer::query()
            ->withCount([
                'orders as outstanding_orders_count' => function (Builder $query): void {
                    $query->where('status', '!=', 'Order Cancelled');
                },
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $customerQuery) use ($search): void {
                    $customerQuery
                        ->whereLike('name', "%{$search}%")
                        ->orWhereLike('company', "%{$search}%");
                });
            })
            ->orderBy('id')
            ->get();

        $customerSuggestions = Customer::query()
            ->orderBy('name')
            ->get(['name', 'company'])
            ->flatMap(static fn (Customer $customer): array => array_filter([$customer->name, $customer->company]))
            ->unique()
            ->values();

        return view('customers.index', [
            'customers' => $customers,
            'customerSuggestions' => $customerSuggestions,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('customers.create');
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', [
            'customer' => $customer,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:25',
            'email' => 'required|email|unique:customers,email',
            'company' => 'nullable|string|max:50',
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        Customer::create($validated);

        return redirect()->route('customers.index')->with('success', 'Customer saved successfully.');
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:25',
            'email' => [
                'required',
                'email',
                Rule::unique('customers', 'email')->ignore($customer->id),
            ],
            'company' => 'nullable|string|max:50',
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $password = $validated['password'] ?? null;
        unset($validated['password']);

        $customer->fill($validated);

        if ($password !== null && $password !== '') {
            $customer->password = $password;
        }

        $customer->save();

        return redirect()->route('customers.index')->with('success', 'Customer saved successfully.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $hasOutstandingOrders = $customer->orders()
            ->where('status', '!=', 'Order Cancelled')
            ->exists();

        if ($hasOutstandingOrders) {
            return back()->with('error', 'This customer has outstanding orders and cannot be deleted.');
        }

        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Customer deleted successfully.');
    }
}
