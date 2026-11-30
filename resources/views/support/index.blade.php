@extends('layouts.app')

@section('title', 'Support Chat')

@push('styles')
    <style>
        .support-inbox-layout {
            display: grid;
            grid-template-columns: minmax(14rem, 19rem) minmax(0, 1fr);
            min-height: 34rem;
        }

        .support-inbox {
            border-right: 1px solid #e5e7eb;
            background: #fff;
        }

        .support-inbox h2 {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            font-size: 1rem;
        }

        .support-contact-list {
            display: flex;
            flex-direction: column;
            max-height: 34rem;
            overflow-y: auto;
        }

        .support-contact {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            padding: 0.85rem 1rem;
            border: 0;
            border-bottom: 1px solid #f3f4f6;
            background: #fff;
            color: #111827;
            text-align: left;
            cursor: pointer;
        }

        .support-contact:hover,
        .support-contact[aria-current="true"] {
            background: #eef2ff;
        }

        .support-contact-preview {
            overflow: hidden;
            color: #6b7280;
            font-size: 0.8rem;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .support-contact-time {
            color: #6b7280;
            font-size: 0.7rem;
        }

        .admin-chat {
            display: flex;
            min-width: 0;
            flex-direction: column;
            background: #f8fafc;
        }

        .admin-chat-heading {
            min-height: 3.5rem;
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            background: #fff;
        }

        .admin-chat-messages {
            display: flex;
            flex: 1;
            flex-direction: column;
            gap: 0.65rem;
            min-height: 18rem;
            max-height: 26rem;
            padding: 1rem;
            overflow-y: auto;
        }

        .admin-chat-message {
            max-width: 82%;
            padding: 0.65rem 0.8rem;
            border-radius: 0.75rem;
            background: #e5e7eb;
            overflow-wrap: anywhere;
        }

        .admin-chat-message--admin {
            align-self: flex-end;
            background: #e0e7ff;
        }

        .admin-chat-message--customer {
            align-self: flex-start;
            background: #fff;
            border: 1px solid #e5e7eb;
        }

        .admin-chat-message p {
            margin: 0.2rem 0;
            white-space: pre-wrap;
        }

        .admin-chat-message small {
            color: #6b7280;
            font-size: 0.7rem;
        }

        .admin-chat-compose {
            display: flex;
            align-items: flex-end;
            gap: 0.65rem;
            padding: 1rem;
            border-top: 1px solid #e5e7eb;
            background: #fff;
        }

        .admin-chat-compose textarea {
            flex: 1;
            min-width: 0;
            min-height: 2.75rem;
            max-height: 8rem;
            resize: vertical;
        }

        .admin-chat-status {
            padding: 0 1rem 0.75rem;
            color: #b91c1c;
            font-size: 0.85rem;
        }

        @media (max-width: 700px) {
            .support-inbox-layout {
                grid-template-columns: minmax(8rem, 35%) minmax(0, 1fr);
            }

            .support-contact {
                padding: 0.75rem 0.6rem;
            }

            .admin-chat-compose {
                align-items: stretch;
                flex-direction: column;
            }
        }

        @media (prefers-color-scheme: dark) {
            .support-inbox,
            .support-inbox h2,
            .support-contact,
            .admin-chat-heading,
            .admin-chat-compose {
                border-color: #374151;
                background: #1f2937;
                color: #f9fafb;
            }

            .support-contact:hover,
            .support-contact[aria-current="true"] {
                background: #312e81;
            }

            .admin-chat,
            .admin-chat-message--customer {
                background: #111827;
                color: #f9fafb;
            }

            .admin-chat-message--admin {
                background: #312e81;
            }
        }
    </style>
@endpush

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1>Support Chat</h1>
                <p class="empty-state">Reply to customer messages. New messages appear automatically.</p>
            </div>
        </div>

        <section class="surface support-inbox-layout" id="admin-support-chat"
            data-conversations-url="{{ route('support.conversations') }}"
            data-messages-url-template="{{ route('support.admin.messages', ['customer' => '__CUSTOMER_ID__']) }}"
            data-send-url-template="{{ route('support.admin.messages.store', ['customer' => '__CUSTOMER_ID__']) }}"
            data-csrf-token="{{ $csrfToken }}">
            <aside class="support-inbox" aria-label="Customer conversations">
                <h2>Conversations</h2>
                <div class="support-contact-list" id="support-contact-list" aria-live="polite">
                    @forelse ($customers as $customer)
                        <button class="support-contact" type="button" data-customer-id="{{ $customer->id }}"
                            data-customer-name="{{ $customer->name }}">
                            <strong>{{ $customer->name }}</strong>
                            <span class="support-contact-preview">{{ $customer->latestSupportMessage?->body }}</span>
                            <span class="support-contact-time">{{ $customer->latestSupportMessage?->created_at?->format('H:i') }}</span>
                        </button>
                    @empty
                        <p class="surface-body empty-state" id="support-no-conversations">No customer messages yet.</p>
                    @endforelse
                </div>
            </aside>

            <div class="admin-chat">
                <h2 class="admin-chat-heading" id="admin-chat-heading">Choose a conversation</h2>
                <div class="admin-chat-messages" id="admin-chat-messages" role="log" aria-live="polite">
                    <p class="empty-state" id="admin-chat-empty">Select a customer to read and reply to messages.</p>
                </div>
                <p class="admin-chat-status" id="admin-chat-status" role="status" aria-live="polite"></p>
                <form class="admin-chat-compose" id="admin-chat-form" hidden>
                    <label for="admin-chat-input" hidden>Reply to customer</label>
                    <textarea class="form-control" id="admin-chat-input" name="body" maxlength="2000" placeholder="Write a reply…" required></textarea>
                    <button class="button button-primary" type="submit">Send reply</button>
                </form>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const chat = document.getElementById('admin-support-chat');
            if (!chat) return;

            const contactList = document.getElementById('support-contact-list');
            const heading = document.getElementById('admin-chat-heading');
            const messagesList = document.getElementById('admin-chat-messages');
            const emptyMessage = document.getElementById('admin-chat-empty');
            const status = document.getElementById('admin-chat-status');
            const form = document.getElementById('admin-chat-form');
            const input = document.getElementById('admin-chat-input');
            let selectedCustomerId = null;
            let selectedCustomerName = '';
            let lastMessageId = 0;
            let contactsLoading = false;
            let messagesLoading = false;
            let sending = false;

            const appendMessage = (message) => {
                if (Number(message.id) <= lastMessageId) return;
                emptyMessage.remove();

                const bubble = document.createElement('article');
                bubble.className = `admin-chat-message admin-chat-message--${message.sender}`;
                const sender = document.createElement('strong');
                sender.textContent = message.sender === 'admin' ? 'You' : selectedCustomerName;
                const body = document.createElement('p');
                body.textContent = message.body;
                const time = document.createElement('small');
                time.textContent = message.sentAt;
                bubble.append(sender, body, time);
                messagesList.append(bubble);
                lastMessageId = Number(message.id);
                messagesList.scrollTop = messagesList.scrollHeight;
            };

            const selectCustomer = (customerId, customerName) => {
                selectedCustomerId = Number(customerId);
                selectedCustomerName = customerName;
                lastMessageId = 0;
                heading.textContent = customerName;
                form.hidden = false;
                messagesList.replaceChildren();
                contactList.querySelectorAll('[data-customer-id]').forEach((button) => {
                    button.setAttribute('aria-current', String(Number(button.dataset.customerId) === selectedCustomerId));
                });
                loadMessages();
            };

            const renderContacts = (customers) => {
                const existingSelection = selectedCustomerId;
                contactList.replaceChildren();

                customers.forEach((customer) => {
                    const button = document.createElement('button');
                    button.className = 'support-contact';
                    button.type = 'button';
                    button.dataset.customerId = String(customer.id);
                    button.dataset.customerName = customer.name;
                    button.setAttribute('aria-current', String(Number(customer.id) === existingSelection));
                    const name = document.createElement('strong');
                    name.textContent = customer.name;
                    const preview = document.createElement('span');
                    preview.className = 'support-contact-preview';
                    preview.textContent = `${customer.lastSender === 'admin' ? 'You: ' : ''}${customer.lastMessage ?? ''}`;
                    const time = document.createElement('span');
                    time.className = 'support-contact-time';
                    time.textContent = customer.updatedAt ?? '';
                    button.append(name, preview, time);
                    contactList.append(button);
                });

                if (customers.length === 0) {
                    const empty = document.createElement('p');
                    empty.className = 'surface-body empty-state';
                    empty.textContent = 'No customer messages yet.';
                    contactList.append(empty);
                    if (selectedCustomerId === null) {
                        heading.textContent = 'Choose a conversation';
                    }
                    return;
                }

                const selected = customers.find((customer) => Number(customer.id) === selectedCustomerId);
                if (selected) {
                    selectedCustomerName = selected.name;
                    heading.textContent = selected.name;
                } else if (selectedCustomerId === null) {
                    selectCustomer(customers[0].id, customers[0].name);
                }
            };

            const loadContacts = async () => {
                if (contactsLoading || document.hidden) return;
                contactsLoading = true;
                try {
                    const response = await fetch(chat.dataset.conversationsUrl, { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error('Conversations could not be loaded.');
                    const result = await response.json();
                    renderContacts(result.customers);
                } catch {
                    status.textContent = 'The inbox is reconnecting.';
                } finally {
                    contactsLoading = false;
                }
            };

            const loadMessages = async () => {
                if (messagesLoading || selectedCustomerId === null || document.hidden) return;
                messagesLoading = true;
                const requestedCustomerId = selectedCustomerId;
                try {
                    const url = new URL(chat.dataset.messagesUrlTemplate.replace('__CUSTOMER_ID__', requestedCustomerId), window.location.origin);
                    url.searchParams.set('after', String(lastMessageId));
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error('Messages could not be loaded.');
                    const result = await response.json();
                    if (requestedCustomerId === selectedCustomerId) {
                        result.messages.forEach(appendMessage);
                        status.textContent = '';
                    }
                } catch {
                    if (requestedCustomerId === selectedCustomerId) {
                        status.textContent = 'Messages are reconnecting.';
                    }
                } finally {
                    messagesLoading = false;
                }
            };

            contactList.addEventListener('click', (event) => {
                const button = event.target.closest('[data-customer-id]');
                if (button) selectCustomer(button.dataset.customerId, button.dataset.customerName);
            });

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (sending || selectedCustomerId === null || !input.value.trim()) return;
                sending = true;
                const submitButton = form.querySelector('button[type="submit"]');
                submitButton.disabled = true;
                status.textContent = '';
                try {
                    const url = chat.dataset.sendUrlTemplate.replace('__CUSTOMER_ID__', selectedCustomerId);
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': chat.dataset.csrfToken,
                        },
                        body: JSON.stringify({ body: input.value }),
                    });
                    const result = await response.json();
                    if (!response.ok) throw new Error(result.message || 'Your reply could not be sent.');
                    appendMessage(result.message);
                    input.value = '';
                    loadContacts();
                } catch (error) {
                    status.textContent = error.message;
                } finally {
                    sending = false;
                    submitButton.disabled = false;
                    input.focus();
                }
            });

            loadContacts();
            window.setInterval(loadContacts, 5000);
            window.setInterval(loadMessages, 2500);
        })();
    </script>
@endpush
