(function () {
    const QUEUE_KEY = 'scrapbook_offline_queue';
    const LAST_SYNC_KEY = 'scrapbook_last_sync';

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('./sw.js').catch(() => {});
        });
    }

    function genTxId() {
        if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
        return 'tx-' + Date.now() + '-' + Math.random().toString(16).slice(2);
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

    function updateConnBadge() {
        const badge = document.getElementById('connStatusBadge');
        if (!badge) return;
        if (navigator.onLine) {
            badge.className = 'badge bg-soft-green d-none d-sm-inline-flex align-items-center gap-1 py-1 px-2';
            badge.innerHTML = '<i class="bi bi-circle-fill" style="font-size:7px;"></i><span>Online</span>';
        } else {
            badge.className = 'badge bg-soft-red d-none d-sm-inline-flex align-items-center gap-1 py-1 px-2';
            badge.innerHTML = '<i class="bi bi-wifi-off" style="font-size:10px;"></i><span>Offline</span>';
        }
    }

    function updateStatusBar(errorMsg) {
        updateConnBadge();
        const bar = document.getElementById('offlineStatusBar');
        if (!bar) return;

        const queue = getQueue();
        const isOffline = !navigator.onLine;
        const lastSync = localStorage.getItem(LAST_SYNC_KEY);

        if (errorMsg) {
            bar.className = 'alert alert-danger py-2 px-3 mb-3 d-flex justify-content-between align-items-center small';
            bar.innerHTML = `<span><i class="bi bi-exclamation-triangle me-1"></i> ${errorMsg}</span>
                <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="window.syncOfflineQueue()">Retry</button>`;
            return;
        }

        if (!isOffline && queue.length === 0) {
            bar.classList.add('d-none');
            return;
        }

        bar.classList.remove('d-none');
        if (isOffline) {
            bar.className = 'alert alert-warning py-2 px-3 mb-3 d-flex justify-content-between align-items-center small';
            bar.innerHTML = `<span><i class="bi bi-wifi-off me-1"></i> <strong>Offline Mode:</strong> Entries phone mein save hongi (${queue.length} pending).</span>`;
        } else if (queue.length > 0) {
            bar.className = 'alert alert-info py-2 px-3 mb-3 d-flex justify-content-between align-items-center small';
            bar.innerHTML = `<span><i class="bi bi-cloud-arrow-up me-1"></i> <strong>${queue.length}</strong> offline entries sync ke liye tayyar hain.${lastSync ? ' (Last sync: ' + lastSync + ')' : ''}</span>
                <button type="button" class="btn btn-primary btn-sm py-0 px-2" onclick="window.syncOfflineQueue()">Sync Now</button>`;
        }
    }

    let syncing = false;
    window.syncOfflineQueue = async function () {
        if (!navigator.onLine || syncing) return;
        const queue = getQueue();
        if (queue.length === 0) return;

        syncing = true;
        const bar = document.getElementById('offlineStatusBar');
        if (bar) {
            bar.className = 'alert alert-info py-2 px-3 mb-3 small';
            bar.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Syncing offline entries...';
        }

        try {
            const res = await fetch('./api/sync.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ items: queue })
            });
            const data = await res.json();
            if (res.ok && data && data.ok) {
                localStorage.removeItem(QUEUE_KEY);
                localStorage.setItem(LAST_SYNC_KEY, new Date().toLocaleTimeString());
                updateStatusBar();
                alert((data.synced || 0) + ' offline entries server par sync ho gayin!');
                window.location.reload();
            } else {
                updateStatusBar('Sync failed: ' + (data.error || 'Server error'));
            }
        } catch (err) {
            updateStatusBar('Sync failed due to network error. Please retry.');
        } finally {
            syncing = false;
        }
    };

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || form.method.toUpperCase() !== 'POST') return;

        const actionInput = form.querySelector('input[name="action"]');
        const actionVal = actionInput ? actionInput.value : '';
        const queueableActions = ['create_trip', 'add_purchase', 'add_sale', 'add_expense', 'add_party', 'add_payment'];

        if (!navigator.onLine && queueableActions.includes(actionVal)) {
            e.preventDefault();
            const fd = new FormData(form);
            const payload = {};
            fd.forEach((v, k) => { payload[k] = v; });

            if (!payload.client_tx_id) {
                payload.client_tx_id = genTxId();
            }
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('id')) {
                payload._trip_id = urlParams.get('id');
            }
            payload._queued_at = new Date().toISOString();

            const queue = getQueue();
            queue.push(payload);
            saveQueue(queue);

            const modalEl = form.closest('.modal');
            if (modalEl && window.bootstrap) {
                const modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();
            }
            form.reset();
            alert('Internet band hai — Entry phone mein offline save ho gayi hai. Net aate hi khud sync ho jayegi.');
            return;
        }

        // Prevent accidental double submit when online
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn && !submitBtn.dataset.submitted) {
            submitBtn.dataset.submitted = '1';
            setTimeout(() => { submitBtn.disabled = true; }, 10);
        }
    });

    window.addEventListener('online', () => {
        updateStatusBar();
        window.syncOfflineQueue();
    });
    window.addEventListener('offline', () => updateStatusBar());
    document.addEventListener('DOMContentLoaded', () => {
        updateStatusBar();
        if (navigator.onLine && getQueue().length > 0) {
            window.syncOfflineQueue();
        }
    });
})();
