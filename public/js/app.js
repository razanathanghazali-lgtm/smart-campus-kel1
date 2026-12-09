// Shared utilities: single Fetch wrapper, CSRF, notification polling, toasts, modal, sidebar (PRD 12.8).
(function () {
    function readCookie(name) {
        var match = document.cookie.match(new RegExp('(^|;\\s*)' + name + '=([^;]*)'));
        return match ? decodeURIComponent(match[2]) : null;
    }

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : readCookie('XSRF-TOKEN');
    }

    /**
     * One wrapper Fetch: adds Accept JSON + CSRF, sends cookies, turns non-2xx into an error
     * carrying status + errors. Use async/await.
     */
    window.apiFetch = async function (url, options) {
        options = options || {};
        var headers = Object.assign({ 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, options.headers || {});
        var token = readCookie('XSRF-TOKEN') || csrfToken();
        if (token) headers['X-XSRF-TOKEN'] = token;
        if (!(options.body instanceof FormData) && !headers['Content-Type'] && options.body) {
            headers['Content-Type'] = 'application/json';
        }

        var response = await fetch(url, Object.assign({}, options, {
            headers: headers,
            credentials: 'same-origin',
        }));

        var data = null;
        var text = await response.text();
        try { data = text ? JSON.parse(text) : null; } catch (e) { data = text; }

        if (!response.ok) {
            var err = new Error((data && data.message) || ('HTTP ' + response.status));
            err.status = response.status;
            err.errors = (data && data.errors) || {};
            err.data = data;
            throw err;
        }
        return data;
    };

    // ---------- Toast ----------
    window.toast = function (message, type) {
        var region = document.getElementById('toast-region');
        if (!region) return;
        var el = document.createElement('div');
        el.className = 'toast ' + (type || 'success');
        el.setAttribute('role', 'status');
        var close = document.createElement('button');
        close.className = 'close'; close.type = 'button'; close.textContent = 'x'; close.setAttribute('aria-label', 'Tutup');
        close.addEventListener('click', function () { el.remove(); });
        var span = document.createElement('span'); span.textContent = message;
        el.appendChild(span); el.appendChild(close); region.appendChild(el);
        setTimeout(function () { el.remove(); }, 6000); // hilang otomatis 6 detik
    };

    // ---------- Confirm modal (focus-trapped, Esc closes, initial focus Kembali) ----------
    window.confirmModal = function (opts) {
        return new Promise(function (resolve) {
            var lastFocus = document.activeElement;
            var backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop';
            var modal = document.createElement('div');
            modal.className = 'modal'; modal.setAttribute('role', 'dialog'); modal.setAttribute('aria-modal', 'true');
            modal.setAttribute('aria-labelledby', 'modal-title');

            var title = document.createElement('h2'); title.id = 'modal-title'; title.textContent = opts.title || 'Konfirmasi';
            var msg = document.createElement('p'); msg.textContent = opts.message || '';
            var reasonWrap = null; var reasonInput = null;
            if (opts.reason) {
                reasonWrap = document.createElement('div'); reasonWrap.className = 'field';
                var lbl = document.createElement('label'); lbl.textContent = opts.reasonLabel || 'Alasan'; lbl.setAttribute('for', 'modal-reason');
                reasonInput = document.createElement('textarea'); reasonInput.id = 'modal-reason';
                reasonWrap.appendChild(lbl); reasonWrap.appendChild(reasonInput);
            }
            var btnRow = document.createElement('div'); btnRow.className = 'row end';
            var back = document.createElement('button'); back.type = 'button'; back.className = 'btn secondary'; back.textContent = 'Kembali';
            var ok = document.createElement('button'); ok.type = 'button'; ok.className = 'btn danger'; ok.textContent = opts.confirmText || 'Ya, batalkan';
            btnRow.appendChild(back); btnRow.appendChild(ok);
            modal.appendChild(title); modal.appendChild(msg); if (reasonWrap) modal.appendChild(reasonWrap); modal.appendChild(btnRow);
            backdrop.appendChild(modal); document.body.appendChild(backdrop);

            function close(result) {
                document.removeEventListener('keydown', onKey);
                backdrop.remove();
                if (lastFocus && lastFocus.focus) lastFocus.focus();
                resolve(result);
            }
            function onKey(e) {
                if (e.key === 'Escape') close(null);
                if (e.key === 'Tab') { // simple focus trap
                    var f = modal.querySelectorAll('button, textarea, input, [tabindex]');
                    if (!f.length) return;
                    var first = f[0], last = f[f.length - 1];
                    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
                }
            }
            back.addEventListener('click', function () { close(null); });
            ok.addEventListener('click', function () { close({ confirmed: true, reason: reasonInput ? reasonInput.value : null }); });
            backdrop.addEventListener('click', function (e) { if (e.target === backdrop) close(null); });
            document.addEventListener('keydown', onKey);
            back.focus(); // fokus awal ada pada Kembali
        });
    };

    // Confirm forms marked data-confirm (non-reversible actions).
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form.hasAttribute('data-confirm')) {
            e.preventDefault();
            var msg = form.getAttribute('data-confirm');
            confirmModal({ title: 'Konfirmasi', message: msg, confirmText: form.getAttribute('data-confirm-text') || 'Ya' })
                .then(function (res) { if (res && res.confirmed) form.submit(); });
        }
    });

    // ---------- Sidebar drawer ----------
    var toggle = document.getElementById('menu-toggle');
    var sidebar = document.getElementById('sidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            var open = sidebar.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        sidebar.addEventListener('click', function (e) { if (e.target.tagName === 'A') sidebar.classList.remove('open'); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') sidebar.classList.remove('open'); });
        document.addEventListener('click', function (e) { // ketuk di luar menutup
            if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && !toggle.contains(e.target)) sidebar.classList.remove('open');
        });
    }

    // ---------- Notification polling (30s, paused when tab hidden) ----------
    function updateBadge(count) {
        var badge = document.getElementById('notif-badge');
        if (badge) badge.textContent = count;
    }
    async function pollNotifications() {
        if (document.hidden) return; // dijeda saat tab tersembunyi
        try {
            var data = await apiFetch('/api/v1/notifications', { method: 'GET' });
            var count = (data && data.meta && data.meta.unread_count) || 0;
            updateBadge(count);
        } catch (e) { /* senyap; dicoba lagi pada siklus berikutnya */ }
    }
    if (document.getElementById('notif-badge')) {
        setInterval(pollNotifications, 30000);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) pollNotifications(); });
    }

    // ---------- Flash -> toast ----------
    document.querySelectorAll('.flash').forEach(function (f) {
        // keep inline; no-op
    });
})();
