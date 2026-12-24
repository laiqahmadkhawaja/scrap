(function () {
    const QUEUE_KEY = 'scrapbook_offline_queue';

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('./sw.js').catch(() => {});
        });
    }

    function getQueue() {
        try {
            return JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]');
        } catch (e) {
            return [];
        }
    }

    function saveQueue(q) {
        localStorage.setItem(QUEUE_KEY, JSON.stringify(q));
        updateStatusBar();
    }

    function updateStatusBar() {
        const bar = document.getElementById('offlineStatusBar');
        if (!bar) return;

        const queue = getQueue();
        const isOffline = !navigator.onLine;

        if (!isOffline && queue.length === 0) {
            bar.classList.add('d-none');
            return;
        }

        bar.classList.remove('d-none');
        if (isOffline) {
            bar.className = 'alert alert-warning py-2 px-3 mb-3 d-flex justify-content-between align-items-center small';
            bar.innerHTML = `
                <span><i class="bi bi-wifi-off me-1"></i> <strong>Offline Mode:</strong> Entries phone mein save hongi (${queue.length} pending).</span>
            `;
        } else if (queue.length > 0) {
            bar.className = 'alert alert-info py-2 px-3 mb-3 d-flex justify-content-between align-items-center small';
            bar.innerHTML = `
                <span><i class="bi bi-cloud-arrow-up me-1"></i> <strong>${queue.length}</strong> offline entries sync hone ke liye tayyar hain.</span>
                <button type="button" class="btn btn-primary btn-sm py-0 px-2" onclick="window.syncOfflineQueue()">Sync Now</button>
            `;
        }
    }

    window.syncOfflineQueue = async function () {
        if (!navigator.onLine) return;
        const queue = getQueue();
        if (queue.length === 0) return;

        try {
            const res = await fetch('./api/sync.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ items: queue })
            });
            const data = await res.json();
            if (data && data.ok) {
                localStorage.removeItem(QUEUE_KEY);
                updateStatusBar();
                alert(data.synced + ' offline entries server par save ho gayin!');
                window.location.reload();
            }
        } catch (err) {
            console.warn('Sync failed, will retry when online.', err);
        }
    };

    // Intercept POST forms when offline
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || form.method.toUpperCase() !== 'POST') return;

        const actionInput = form.querySelector('input[name="action"]');
        const actionVal = actionInput ? actionInput.value : '';
        // Only queue data-entry forms when offline
        const queueableActions = ['create_trip', 'add_purchase', 'add_sale', 'add_expense', 'add_party', 'add_payment'];
        if (!queueableActions.includes(actionVal)) return;

        if (!navigator.onLine) {
            e.preventDefault();
            const fd = new FormData(form);
            const payload = {};
            fd.forEach((v, k) => { payload[k] = v; });

            // Include trip_id from URL if on trip_detail.php
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('id')) {
                payload._trip_id = urlParams.get('id');
            }
            payload._queued_at = new Date().toISOString();

            const queue = getQueue();
            queue.push(payload);
            saveQueue(queue);

            // Close modal if inside one
            const modalEl = form.closest('.modal');
            if (modalEl && window.bootstrap) {
                const modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();
            }
            form.reset();
            alert('Internet band hai — Entry phone mein offline save ho gayi hai. Net aate hi khud sync ho jayegi.');
        }
    });

    window.addEventListener('online', () => {
        updateStatusBar();
        window.syncOfflineQueue();
    });
    window.addEventListener('offline', updateStatusBar);
    document.addEventListener('DOMContentLoaded', () => {
        updateStatusBar();
        if (navigator.onLine && getQueue().length > 0) {
            window.syncOfflineQueue();
        }
    });
})();
