/**
 * Lightweight conversation polling.
 *
 * - No WebSockets or external dependencies.
 * - Fetches only messages newer than the last rendered id.
 * - Stops while the tab is hidden and on page unload.
 * - Server-side authorization runs on every request.
 */
const root = document.querySelector('[data-chat]');

if (root) {
    const messagesElement = root.querySelector('[data-chat-messages]');
    const statusElement = root.querySelector('[data-chat-status]');
    const pollUrl = root.dataset.pollUrl;
    const pollInterval = Math.max(3000, Number(root.dataset.pollInterval) || 4000);

    let lastId = Number(root.dataset.after) || 0;
    let timer = null;
    let inFlight = false;
    let stopped = false;

    const seenIds = new Set();

    messagesElement?.querySelectorAll('[data-message-id]').forEach((element) => {
        seenIds.add(String(element.dataset.messageId));
    });

    const isNearBottom = () => {
        if (!messagesElement) {
            return true;
        }

        return messagesElement.scrollHeight - messagesElement.scrollTop - messagesElement.clientHeight < 120;
    };

    const scrollToBottom = (behavior = 'auto') => {
        if (!messagesElement) {
            return;
        }

        messagesElement.scrollTo({ top: messagesElement.scrollHeight, behavior });
    };

    const showError = () => statusElement?.classList.remove('hidden');
    const hideError = () => statusElement?.classList.add('hidden');

    const appendMessages = (data) => {
        if (!messagesElement || !Array.isArray(data?.messages)) {
            return;
        }

        const shouldScroll = isNearBottom();

        data.messages.forEach((message) => {
            const id = String(message.id);

            // Both the server (id > after) and the client guard against
            // duplicates when responses overlap.
            if (seenIds.has(id)) {
                return;
            }

            seenIds.add(id);
            messagesElement.insertAdjacentHTML('beforeend', message.html);
            lastId = Math.max(lastId, Number(message.id) || 0);
        });

        lastId = Math.max(lastId, Number(data.last_id) || 0);
        root.dataset.after = String(lastId);

        if (data.messages.length > 0) {
            messagesElement.querySelector('[data-chat-empty]')?.remove();

            if (shouldScroll) {
                scrollToBottom();
            }
        }
    };

    const poll = async () => {
        if (inFlight || stopped || document.visibilityState === 'hidden') {
            return;
        }

        inFlight = true;

        try {
            const response = await fetch(`${pollUrl}?after=${encodeURIComponent(lastId)}`, {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            if (!response.ok) {
                throw new Error(`Message polling failed with status ${response.status}`);
            }

            appendMessages(await response.json());
            hideError();
        } catch (error) {
            // Network failures are expected on flaky connections. Keep the
            // page usable, show a small notice and retry on the next tick.
            showError();
        } finally {
            inFlight = false;
        }
    };

    const start = () => {
        if (timer !== null || stopped) {
            return;
        }

        timer = window.setInterval(poll, pollInterval);
    };

    const stop = () => {
        if (timer !== null) {
            window.clearInterval(timer);
            timer = null;
        }
    };

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') {
            stop();
        } else {
            start();
            poll();
        }
    });

    window.addEventListener('pagehide', () => {
        stopped = true;
        stop();
    });

    window.addEventListener('beforeunload', () => {
        stopped = true;
        stop();
    });

    scrollToBottom();
    start();
    poll();
}
