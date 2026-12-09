// Asynchronous availability + booking (PRD 12.8). Uses shared apiFetch wrapper.
(function () {
    var form = document.getElementById('booking-form');
    if (!form) return;

    var selected = null;
    var selFacility = document.getElementById('sel-facility');
    var selSession = document.getElementById('sel-session');
    var selFacilityName = document.getElementById('sel-facility-name');
    var selSessionName = document.getElementById('sel-session-name');
    var selDate = document.getElementById('sel-date');
    var selBookingDate = document.getElementById('sel-booking-date');
    var bookSubmit = document.getElementById('book-submit');
    var bookStatus = document.getElementById('book-status');
    var purposeInput = document.getElementById('purpose');

    document.getElementById('apply-filters').addEventListener('click', applyFilters);
    document.getElementById('category').addEventListener('change', applyFilters);
    document.getElementById('date').addEventListener('change', applyFilters);
    document.getElementById('capacity').addEventListener('change', applyFilters);

    document.getElementById('availability-body').addEventListener('click', function (e) {
        var slot = e.target.closest('.slot');
        if (!slot || slot.disabled) return;
        document.querySelectorAll('.slot.selected').forEach(function (s) { s.classList.remove('selected'); });
        slot.classList.add('selected');
        selected = {
            facility_id: slot.dataset.facility,
            session_id: slot.dataset.session,
            facilityName: slot.dataset.facilityName,
            sessionName: slot.dataset.sessionName,
        };
        selFacility.value = selected.facility_id;
        selSession.value = selected.session_id;
        selFacilityName.textContent = selected.facilityName;
        selSessionName.textContent = selected.sessionName;
        bookSubmit.disabled = false;
    });

    function currentParams() {
        return new URLSearchParams({
            category: document.getElementById('category').value || '',
            date: document.getElementById('date').value || '',
            capacity: document.getElementById('capacity').value || '',
        });
    }

    function applyFilters() {
        var params = currentParams();
        history.replaceState(null, '', location.pathname + '?' + params.toString()); // query string diperbarui
        reloadGrid();
    }

    // Skeleton + network-error handling with retry.
    function reloadGrid() {
        var status = document.getElementById('availability-status');
        var body = document.getElementById('availability-body');
        status.textContent = 'Memuat ketersediaan ruang...';
        body.setAttribute('aria-busy', 'true');

        var date = document.getElementById('date').value;
        var url = location.pathname + '?' + currentParams().toString();

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) throw new Error('network'); return r.text(); })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var newBody = doc.getElementById('availability-body');
                if (newBody) { body.innerHTML = newBody.innerHTML; }
                body.setAttribute('aria-busy', 'false');
                status.textContent = '';
                selDate.textContent = date;
                selBookingDate.value = date;
            })
            .catch(function () {
                body.setAttribute('aria-busy', 'false');
                status.innerHTML = '';
                var msg = document.createElement('span');
                msg.textContent = 'Data tidak dapat dimuat. ';
                var retry = document.createElement('button');
                retry.type = 'button'; retry.className = 'btn secondary'; retry.textContent = 'Coba lagi';
                retry.addEventListener('click', reloadGrid);
                status.appendChild(msg); status.appendChild(retry);
            });
    }

    // Async booking creation with clear processing state + error handling.
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!selected) return;

        bookSubmit.disabled = true;
        bookSubmit.textContent = 'Memproses';
        bookStatus.textContent = '';
        clearColumnErrors();

        var payload = {
            facility_id: Number(selected.facility_id),
            session_id: Number(selected.session_id),
            booking_date: selBookingDate.value,
            purpose: purposeInput.value,
        };

        window.apiFetch('/api/v1/bookings', { method: 'POST', body: JSON.stringify(payload) })
            .then(function () {
                window.toast('Pemesanan dibuat.', 'success');
                bookSubmit.disabled = false; bookSubmit.textContent = 'Ajukan pemesanan';
                reloadGrid();
            })
            .catch(function (err) {
                bookSubmit.disabled = false; bookSubmit.textContent = 'Ajukan pemesanan';
                if (err.status === 409) {
                    // conflict: message + reload availability
                    bookStatus.textContent = err.message;
                    window.toast(err.message, 'error');
                    reloadGrid();
                } else if (err.status === 422) {
                    showColumnErrors(err.errors || {});
                    bookStatus.textContent = err.message || 'Periksa isian.';
                } else {
                    // I-10: network/server error -> show + retry option, no duplicate data
                    bookStatus.textContent = 'Data tidak dapat dimuat. Periksa koneksi lalu coba lagi.';
                    window.toast('Gagal membuat pemesanan.', 'error');
                }
            });
    });

    function clearColumnErrors() {
        form.querySelectorAll('.error').forEach(function (el) { el.remove(); });
    }
    function showColumnErrors(errors) {
        Object.keys(errors).forEach(function (field) {
            var input = form.querySelector('[name="' + field + '"]');
            if (!input) return;
            var msg = document.createElement('span');
            msg.className = 'error'; msg.textContent = (errors[field] || []).join(' ');
            input.parentElement.appendChild(msg);
        });
    }
})();
