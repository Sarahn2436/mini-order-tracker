

<div class="support-widget" id="customer-support-chat"
    data-messages-url="{{ route('customer.support.messages') }}"
    data-send-url="{{ route('customer.support.messages.store') }}"
    data-csrf-token="{{ csrf_token() }}">
    <section class="support-panel" id="support-panel" aria-label="Chat with admin support" hidden>
        <header class="support-panel-header">
            <h2>Chat with support</h2>
            <button class="support-close" id="support-close" type="button" aria-label="Close support chat">Close</button>
        </header>
        <div class="support-messages" id="customer-support-messages" role="log" aria-live="polite">
            <p class="empty-state">Send a message and an admin will reply here.</p>
        </div>
        <p class="support-status" id="customer-support-status" role="status" aria-live="polite"></p>
        <form class="support-compose" id="customer-support-form">
            <label for="customer-support-input" hidden>Your message</label>
            <textarea id="customer-support-input" name="body" maxlength="2000" placeholder="Write a message…" required></textarea>
            <button type="submit">Send</button>
        </form>
    </section>
    <button class="support-toggle" id="support-toggle" type="button" aria-controls="support-panel" aria-expanded="false">
        <span aria-hidden="true">●</span> Chat with us
    </button>
</div>

@push('scripts')
    <script>
        (() => {
            const widget = document.getElementById('customer-support-chat');
            if (!widget) return;

            const panel = document.getElementById('support-panel');
            const toggle = document.getElementById('support-toggle');
            const close = document.getElementById('support-close');
            const list = document.getElementById('customer-support-messages');
            const form = document.getElementById('customer-support-form');
            const input = document.getElementById('customer-support-input');
            const status = document.getElementById('customer-support-status');
            let lastMessageId = 0;
            let sending = false;
            let loading = false;

            const appendMessage = (message) => {
                if (Number(message.id) <= lastMessageId) return;
                list.querySelector('.empty-state')?.remove();

                const bubble = document.createElement('article');
                bubble.className = `support-message support-message--${message.sender}`;
                const sender = document.createElement('strong');
                sender.textContent = message.sender === 'customer' ? 'You' : 'Admin';
                const body = document.createElement('p');
                body.textContent = message.body;
                const time = document.createElement('small');
                time.textContent = message.sentAt;
                bubble.append(sender, body, time);
                list.append(bubble);
                lastMessageId = Number(message.id);
                list.scrollTop = list.scrollHeight;
            };

            const loadMessages = async () => {
                if (loading || panel.hidden || document.hidden) return;
                loading = true;
                try {
                    const url = new URL(widget.dataset.messagesUrl, window.location.origin);
                    url.searchParams.set('after', String(lastMessageId));
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error('Messages could not be loaded.');
                    const result = await response.json();
                    result.messages.forEach(appendMessage);
                    status.textContent = '';
                } catch {
                    status.textContent = 'Chat is reconnecting. Please try again in a moment.';
                } finally {
                    loading = false;
                }
            };

            const setOpen = (isOpen) => {
                panel.hidden = !isOpen;
                toggle.setAttribute('aria-expanded', String(isOpen));
                if (isOpen) {
                    input.focus();
                    loadMessages();
                }
            };

            toggle.addEventListener('click', () => setOpen(panel.hidden));
            close.addEventListener('click', () => setOpen(false));

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (sending || !input.value.trim()) return;
                sending = true;
                const submitButton = form.querySelector('button[type="submit"]');
                submitButton.disabled = true;
                status.textContent = '';

                try {
                    const response = await fetch(widget.dataset.sendUrl, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': widget.dataset.csrfToken,
                        },
                        body: JSON.stringify({ body: input.value }),
                    });
                    const result = await response.json();
                    if (!response.ok) throw new Error(result.message || 'Your message could not be sent.');
                    appendMessage(result.message);
                    input.value = '';
                } catch (error) {
                    status.textContent = error.message;
                } finally {
                    sending = false;
                    submitButton.disabled = false;
                    input.focus();
                }
            });

            window.setInterval(loadMessages, 2500);
        })();
    </script>
@endpush
