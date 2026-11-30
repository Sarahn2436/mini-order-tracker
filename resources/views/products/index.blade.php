@extends('layouts.app')

@section('title', 'Products')

@push('styles')
    <style>
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 14rem), 1fr));
            gap: 1rem;
        }

        .product-card {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .product-image-wrap {
            display: grid;
            min-height: 12rem;
            place-items: center;
            padding: 1rem;
            background: #f3f4f6;
        }

        .product-image {
            width: 100%;
            height: 11rem;
            object-fit: contain;
        }

        .product-details {
            display: flex;
            flex: 1;
            flex-direction: column;
            gap: 0.625rem;
            padding: 1rem;
        }

        .product-title {
            margin: 0;
            font-size: 1rem;
            line-height: 1.4;
        }

        .product-category {
            color: #6b7280;
            font-size: 0.8rem;
            text-transform: capitalize;
        }

        .product-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-top: auto;
            font-size: 0.875rem;
        }

        .product-price {
            font-size: 1.125rem;
            font-weight: 700;
        }

        .product-rating {
            color: #92400e;
        }

        .product-stock {
            color: #6b7280;
            font-size: 0.8rem;
        }

        .product-order-form {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 0.25rem;
        }

        .product-order-quantity {
            width: 5rem;
        }

        .product-search-box {
            position: relative;
        }

        .product-suggestions {
            position: absolute;
            z-index: 20;
            top: calc(100% + 0.375rem);
            right: 0;
            left: 0;
            max-height: 16rem;
            overflow-y: auto;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            background: #fff;
            box-shadow: 0 8px 20px rgb(15 23 42 / 12%);
        }

        .product-suggestion {
            display: block;
            width: 100%;
            padding: 0.625rem 0.75rem;
            border: 0;
            background: transparent;
            color: #1f2937;
            font: inherit;
            text-align: left;
            cursor: pointer;
        }

        .product-suggestion + .product-suggestion {
            border-top: 1px solid #f3f4f6;
        }

        .product-suggestion:hover,
        .product-suggestion[aria-selected="true"] {
            background: #eff6ff;
            color: #1d4ed8;
        }

        @media (prefers-color-scheme: dark) {
            .product-image-wrap {
                background: #111827;
            }

            .product-category,
            .product-stock {
                color: #d1d5db;
            }

            .product-rating {
                color: #fde68a;
            }

            .product-suggestions {
                border-color: #374151;
                background: #1f2937;
            }

            .product-suggestion {
                color: #f9fafb;
            }

            .product-suggestion + .product-suggestion {
                border-color: #374151;
            }

            .product-suggestion:hover,
            .product-suggestion[aria-selected="true"] {
                background: #1e3a8a;
                color: #dbeafe;
            }
        }
    </style>
@endpush

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1>Products</h1>
                <p class="empty-state">Browse sample products from DummyJSON.</p>
            </div>
        </div>

        <section class="surface" aria-label="Product catalogue">
            <div class="surface-body page-stack">
                @if (session()->has('error'))
                    <p class="field-error" role="alert">{{ session('error') }}</p>
                @endif
                @if (session()->has('success'))
                    <p class="notice-success" role="status">{{ session('success') }}</p>
                @endif

                <form class="search-form" id="product-search-form" role="search">
                    <div class="form-field">
                        <label for="product-search">Search products</label>
                        <div class="product-search-box" data-product-search>
                            <input class="form-control" id="product-search" name="search" type="search"
                                placeholder="Search by product name" autocomplete="off" role="combobox"
                                aria-autocomplete="list" aria-expanded="false" aria-controls="product-suggestions">
                            <div class="product-suggestions" id="product-suggestions" role="listbox" hidden></div>
                        </div>
                    </div>
                    <button class="button button-primary" type="submit">Search</button>
                    <button class="button button-secondary" id="clear-product-search" type="button" hidden>Clear</button>
                </form>
                <p class="empty-state" id="product-status" role="status" aria-live="polite">Loading products…</p>
            </div>

            <div class="product-grid surface-body" id="product-grid" aria-label="Products"
                data-customer-order-url="{{ auth('customer')->check() ? route('customer.basket.store') : '' }}"
                data-csrf-token="{{ csrf_token() }}"></div>
        </section>

        <nav class="pagination" id="product-pagination" aria-label="Product pages" hidden>
            <button class="button button-secondary" id="previous-products" type="button">Previous</button>
            <span id="product-page-status"></span>
            <button class="button button-secondary" id="next-products" type="button">Next</button>
        </nav>
    </div>

    <script>
        const productPageSize = 12;
        const productGrid = document.querySelector('#product-grid');
        const productStatus = document.querySelector('#product-status');
        const productPagination = document.querySelector('#product-pagination');
        const productPageStatus = document.querySelector('#product-page-status');
        const productSearchForm = document.querySelector('#product-search-form');
        const productSearchInput = document.querySelector('#product-search');
        const productSearchBox = document.querySelector('[data-product-search]');
        const productSuggestionsList = document.querySelector('#product-suggestions');
        const clearProductSearchButton = document.querySelector('#clear-product-search');
        const previousProductsButton = document.querySelector('#previous-products');
        const nextProductsButton = document.querySelector('#next-products');
        const customerOrderUrl = productGrid.dataset.customerOrderUrl;
        const csrfToken = productGrid.dataset.csrfToken;
        let productSkip = 0;
        let productSearch = '';
        let productRequestId = 0;
        let productSuggestionTimer;
        let productSuggestionRequestId = 0;
        let activeProductSuggestionIndex = -1;

        const closeProductSuggestions = () => {
            window.clearTimeout(productSuggestionTimer);
            productSuggestionRequestId += 1;
            productSuggestionsList.hidden = true;
            productSearchInput.setAttribute('aria-expanded', 'false');
            productSearchInput.removeAttribute('aria-activedescendant');
            activeProductSuggestionIndex = -1;
        };

        const setActiveProductSuggestion = (index) => {
            const suggestions = [...productSuggestionsList.querySelectorAll('[role="option"]')];

            if (suggestions.length === 0) {
                return;
            }

            activeProductSuggestionIndex = (index + suggestions.length) % suggestions.length;
            suggestions.forEach((suggestion, suggestionIndex) => {
                const isActive = suggestionIndex === activeProductSuggestionIndex;
                suggestion.setAttribute('aria-selected', String(isActive));

                if (isActive) {
                    productSearchInput.setAttribute('aria-activedescendant', suggestion.id);
                    suggestion.scrollIntoView({ block: 'nearest' });
                }
            });
        };

        const selectProductSuggestion = (suggestion) => {
            productSearchInput.value = suggestion.textContent;
            closeProductSuggestions();
            productSearchInput.focus();
        };

        const loadProductSuggestions = () => {
            window.clearTimeout(productSuggestionTimer);
            productSuggestionsList.replaceChildren();
            activeProductSuggestionIndex = -1;

            const searchTerm = productSearchInput.value.trim();
            const requestId = ++productSuggestionRequestId;

            if (searchTerm.length < 2) {
                closeProductSuggestions();
                return;
            }

            productSuggestionTimer = window.setTimeout(async () => {
                const query = new URLSearchParams({
                    q: searchTerm,
                    limit: '8',
                    select: 'id,title',
                });

                try {
                    const response = await fetch(`https://dummyjson.com/products/search?${query}`);

                    if (!response.ok) {
                        throw new Error('The product service returned an error.');
                    }

                    const data = await response.json();

                    if (requestId !== productSuggestionRequestId || searchTerm !== productSearchInput.value.trim()) {
                        return;
                    }

                    if (data.products.length === 0) {
                        closeProductSuggestions();
                        return;
                    }

                    data.products.forEach((product, index) => {
                        const suggestion = document.createElement('button');
                        suggestion.type = 'button';
                        suggestion.className = 'product-suggestion';
                        suggestion.id = `product-suggestion-${index}`;
                        suggestion.setAttribute('role', 'option');
                        suggestion.setAttribute('aria-selected', 'false');
                        suggestion.textContent = product.title;
                        suggestion.addEventListener('click', () => selectProductSuggestion(suggestion));
                        productSuggestionsList.append(suggestion);
                    });

                    productSuggestionsList.hidden = false;
                    productSearchInput.setAttribute('aria-expanded', 'true');
                } catch {
                    if (requestId === productSuggestionRequestId) {
                        closeProductSuggestions();
                    }
                }
            }, 250);
        };

        const createProductCard = (product) => {
            const card = document.createElement('article');
            card.className = 'surface product-card';

            const imageWrap = document.createElement('div');
            imageWrap.className = 'product-image-wrap';

            const image = document.createElement('img');
            image.className = 'product-image';
            image.src = product.thumbnail;
            image.alt = product.title;
            image.loading = 'lazy';
            imageWrap.append(image);

            const details = document.createElement('div');
            details.className = 'product-details';

            const category = document.createElement('span');
            category.className = 'product-category';
            category.textContent = product.category;

            const title = document.createElement('h2');
            title.className = 'product-title';
            title.textContent = product.title;

            const description = document.createElement('p');
            description.className = 'empty-state';
            description.textContent = product.description;

            const meta = document.createElement('div');
            meta.className = 'product-meta';

            const price = document.createElement('span');
            price.className = 'product-price';
            price.textContent = new Intl.NumberFormat('en-US', {
                style: 'currency',
                currency: 'USD',
            }).format(product.price);

            const rating = document.createElement('span');
            rating.className = 'product-rating';
            rating.textContent = `★ ${Number(product.rating).toFixed(1)}`;
            meta.append(price, rating);

            const stock = document.createElement('span');
            stock.className = 'product-stock';
            stock.textContent = `${product.stock} in stock`;

            details.append(category, title, description, meta, stock);

            if (customerOrderUrl) {
                const orderForm = document.createElement('form');
                orderForm.className = 'product-order-form';
                orderForm.method = 'POST';
                orderForm.action = customerOrderUrl;

                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = csrfToken;

                const productIdInput = document.createElement('input');
                productIdInput.type = 'hidden';
                productIdInput.name = 'product_id';
                productIdInput.value = String(product.id);

                const quantityLabel = document.createElement('label');
                quantityLabel.htmlFor = `product-quantity-${product.id}`;
                quantityLabel.textContent = 'Qty';

                const quantityInput = document.createElement('input');
                quantityInput.className = 'form-control product-order-quantity';
                quantityInput.id = quantityLabel.htmlFor;
                quantityInput.type = 'number';
                quantityInput.name = 'quantity';
                quantityInput.min = '1';
                quantityInput.max = '100';
                quantityInput.value = '1';
                quantityInput.setAttribute('aria-label', `Quantity for ${product.title}`);

                const orderButton = document.createElement('button');
                orderButton.className = 'button button-primary';
                orderButton.type = 'submit';
                orderButton.textContent = 'Add to basket';

                orderForm.append(csrfInput, productIdInput, quantityLabel, quantityInput, orderButton);
                details.append(orderForm);
            }

            card.append(imageWrap, details);

            return card;
        };

        const loadProducts = async () => {
            const requestId = ++productRequestId;
            const query = new URLSearchParams({
                limit: String(productPageSize),
                skip: String(productSkip),
            });
            const endpoint = productSearch
                ? `https://dummyjson.com/products/search?q=${encodeURIComponent(productSearch)}&${query}`
                : `https://dummyjson.com/products?${query}`;

            productGrid.replaceChildren();
            productStatus.textContent = 'Loading products…';
            productPagination.hidden = true;
            clearProductSearchButton.hidden = productSearch.length === 0;

            try {
                const response = await fetch(endpoint);

                if (!response.ok) {
                    throw new Error('The product service returned an error.');
                }

                const data = await response.json();

                if (requestId !== productRequestId) {
                    return;
                }

                data.products.forEach((product) => productGrid.append(createProductCard(product)));
                productStatus.textContent = data.total === 0
                    ? 'No products found. Try another search.'
                    : `Showing ${productSkip + 1}–${Math.min(productSkip + data.products.length, data.total)} of ${data.total} products`;

                if (data.total > productPageSize) {
                    productPagination.hidden = false;
                    productPageStatus.textContent = `Page ${Math.floor(productSkip / productPageSize) + 1} of ${Math.ceil(data.total / productPageSize)}`;
                    previousProductsButton.disabled = productSkip === 0;
                    nextProductsButton.disabled = productSkip + productPageSize >= data.total;
                }
            } catch {
                if (requestId === productRequestId) {
                    productStatus.textContent = 'Products could not be loaded. Check your connection and try again.';
                }
            }
        };

        productSearchForm.addEventListener('submit', (event) => {
            event.preventDefault();
            closeProductSuggestions();
            productSearch = productSearchInput.value.trim();
            productSkip = 0;
            loadProducts();
        });

        clearProductSearchButton.addEventListener('click', () => {
            productSearchInput.value = '';
            productSearch = '';
            productSkip = 0;
            loadProducts();
        });

        previousProductsButton.addEventListener('click', () => {
            productSkip = Math.max(0, productSkip - productPageSize);
            loadProducts();
        });

        nextProductsButton.addEventListener('click', () => {
            productSkip += productPageSize;
            loadProducts();
        });

        productSearchInput.addEventListener('input', loadProductSuggestions);
        productSearchInput.addEventListener('keydown', (event) => {
            if (productSuggestionsList.hidden) {
                return;
            }

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                setActiveProductSuggestion(activeProductSuggestionIndex + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                const suggestionCount = productSuggestionsList.querySelectorAll('[role="option"]').length;
                setActiveProductSuggestion(activeProductSuggestionIndex < 0 ? suggestionCount - 1 : activeProductSuggestionIndex - 1);
            } else if (event.key === 'Enter' && activeProductSuggestionIndex >= 0) {
                event.preventDefault();
                selectProductSuggestion(productSuggestionsList.querySelectorAll('[role="option"]')[activeProductSuggestionIndex]);
            } else if (event.key === 'Escape') {
                closeProductSuggestions();
            }
        });

        document.addEventListener('click', (event) => {
            if (!productSearchBox.contains(event.target)) {
                closeProductSuggestions();
            }
        });

        loadProducts();
    </script>
@endsection
