@extends('layouts.app')

@section('title', 'Orders')

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <h1>Orders</h1>
            <div class="form-actions">
                <a class="button button-secondary" href="{{ route('orders.export', request()->only('status')) }}">Export CSV</a>
                <a class="button button-primary" href="{{ route('orders.create') }}">Add Order</a>
            </div>
        </div>

        @if (session()->has('success'))
            <p class="notice-success" role="status">{{ session('success') }}</p>
        @endif

        <section class="surface" aria-label="Order list">
            <div class="surface-body page-stack">
                <form class="inline-form" action="{{ route('orders') }}" method="GET">
                    <div class="form-field">
                        <label for="status">Filter by status</label>
                        <select class="form-control" id="status" name="status">
                            <option value="">All statuses</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="button button-primary" type="submit">Filter</button>
                    @if ($selectedStatus)
                        <a class="button button-secondary" href="{{ route('orders') }}">Clear</a>
                    @endif
                </form>

                @if ($orders->isNotEmpty())
                    <p class="empty-state">Showing {{ $orders->firstItem() }} to {{ $orders->lastItem() }} of {{ $orders->total() }} orders</p>
                @endif
            </div>

            <p class="surface-body empty-state" id="orders-empty-state" @if ($orders->isNotEmpty()) hidden @endif>
                    @if ($selectedStatus)
                        No orders found with status {{ $selectedStatus }}.
                    @else
                        No orders have been added yet.
                    @endif
            </p>
                <div class="table-scroll">
                    <table class="data-table" id="orders-table"
                        data-updates-url="{{ route('orders.updates') }}"
                        data-edit-url="{{ route('orders.edit', ['order' => '__ORDER_ID__']) }}"
                        data-delete-url="{{ route('orders.destroy', ['order' => '__ORDER_ID__']) }}"
                        data-csrf-token="{{ csrf_token() }}"
                        data-after-id="{{ $orders->currentPage() === 1 ? ($orders->max('id') ?? 0) : 0 }}"
                        data-status="{{ $selectedStatus ?? '' }}"
                        data-page="{{ $orders->currentPage() }}">
                        <thead>
                            <tr>
                                <th>Order Number</th>
                                <th>Customer</th>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Status</th>
                                <th>Due Date</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="orders-table-body">
                            @foreach ($orders as $order)
                                <tr>
                                    <td>{{ $order->order_number }}</td>
                                    <td>{{ $order->customer?->name ?? 'Unknown customer' }}</td>
                                    <td>{{ $order->product }}</td>
                                    <td>{{ $order->quantity }}</td>
                                    <td>{{ number_format((float) $order->unit_price, 2) }}</td>
                                    <td>{{ $order->status }}</td>
                                    <td style="{{ $order->status !== 'Order Cancelled' && $order->due_date?->isBefore(today()) ? 'color: #b91c1c;' : '' }}">
                                        {{ $order->status === 'Order Cancelled' ? 'N/A' : ($order->due_date?->format('M j, Y') ?? 'N/A') }}
                                    </td>
                                    <td>{{ $order->created_at?->format('M j, Y') }}</td>
                                    <td>
                                        <div class="form-actions">
                                            <a class="button button-secondary" href="{{ route('orders.edit', $order) }}">Edit</a>
                                            <form action="{{ route('orders.destroy', $order) }}" method="POST"
                                                onsubmit="return confirm('Are you sure you want to delete this order?');">
                                                @csrf
                                                @method('DELETE')
                                                <button class="button button-danger" type="submit">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            <p id="orders-live-status" class="empty-state" role="status" aria-live="polite"></p>
        </section>

        @if ($orders->hasPages())
            <nav class="pagination" aria-label="Order pages">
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

@push('scripts')
    <script>
        (() => {
            const table = document.getElementById('orders-table');
            if (!table || table.dataset.page !== '1') return;

            const body = document.getElementById('orders-table-body');
            const statusMessage = document.getElementById('orders-live-status');
            const emptyState = document.getElementById('orders-empty-state');
            let afterId = Number(table.dataset.afterId || 0);
            let requestPending = false;

            const addCell = (row, value, overdue = false) => {
                const cell = document.createElement('td');
                cell.textContent = value ?? '';
                if (overdue) cell.style.color = '#b91c1c';
                row.append(cell);
            };

            const addOrder = (order) => {
                const row = document.createElement('tr');
                addCell(row, order.orderNumber);
                addCell(row, order.customerName);
                addCell(row, order.product);
                addCell(row, order.quantity);
                addCell(row, order.unitPrice);
                addCell(row, order.status);
                addCell(row, order.dueDate, order.dueDateOverdue);
                addCell(row, order.createdAt);

                const actionsCell = document.createElement('td');
                const actions = document.createElement('div');
                actions.className = 'form-actions';
                const editLink = document.createElement('a');
                editLink.className = 'button button-secondary';
                editLink.href = table.dataset.editUrl.replace('__ORDER_ID__', order.id);
                editLink.textContent = 'Edit';
                actions.append(editLink);

                const deleteForm = document.createElement('form');
                deleteForm.action = table.dataset.deleteUrl.replace('__ORDER_ID__', order.id);
                deleteForm.method = 'POST';
                deleteForm.addEventListener('submit', (event) => {
                    if (!window.confirm('Are you sure you want to delete this order?')) event.preventDefault();
                });
                const csrf = document.createElement('input');
                csrf.type = 'hidden'; csrf.name = '_token'; csrf.value = table.dataset.csrfToken;
                const method = document.createElement('input');
                method.type = 'hidden'; method.name = '_method'; method.value = 'DELETE';
                const deleteButton = document.createElement('button');
                deleteButton.className = 'button button-danger'; deleteButton.type = 'submit'; deleteButton.textContent = 'Delete';
                deleteForm.append(csrf, method, deleteButton);
                actions.append(deleteForm);
                actionsCell.append(actions);
                row.append(actionsCell);
                body.prepend(row);
                emptyState.hidden = true;
            };

            const poll = async () => {
                if (requestPending || document.hidden) return;
                requestPending = true;
                try {
                    const url = new URL(table.dataset.updatesUrl, window.location.origin);
                    url.searchParams.set('after', String(afterId));
                    if (table.dataset.status) url.searchParams.set('status', table.dataset.status);
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!response.ok) return;
                    const result = await response.json();
                    result.orders.forEach((order) => {
                        addOrder(order);
                        afterId = Math.max(afterId, Number(order.id));
                    });
                    if (result.orders.length) {
                        table.dataset.afterId = String(afterId);
                        statusMessage.textContent = `${result.orders.length} new order${result.orders.length === 1 ? '' : 's'} added.`;
                    }
                } catch (error) {
                    // A later poll can recover from temporary connection errors.
                } finally {
                    requestPending = false;
                }
            };

            window.setInterval(poll, 5000);
        })();
    </script>
@endpush
