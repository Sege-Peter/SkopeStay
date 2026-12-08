/* My booking: bookings saved on this device, lookup by reference + email, ticket and cancellation. */
(function () {
    const S = window.SSBook;
    const $ = id => document.getElementById(id);
    const list = $('mb-list');
    let bookings = [];          // { view, email }
    let tab = 'upcoming';
    let cancelling = null;
    let lastFocus = null;

    /* ---------- sheets ---------- */
    function openSheet(id) {
        lastFocus = document.activeElement;
        const el = $(id); el.hidden = false;
        document.documentElement.style.overflow = 'hidden';
        const h = el.querySelector('[tabindex="-1"]'); if (h) h.focus({ preventScroll: true });
    }
    function closeSheet(el) {
        el.hidden = true;
        if (!document.querySelector('.bk-sheet-wrap:not([hidden])')) document.documentElement.style.overflow = '';
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }
    document.querySelectorAll('.bk-sheet-wrap').forEach(w => {
        w.addEventListener('click', e => { if (e.target.closest('[data-close]')) closeSheet(w); });
        w.addEventListener('keydown', e => { if (e.key === 'Escape') closeSheet(w); });
    });

    /* ---------- list ---------- */
    function render() {
        const counts = { upcoming: 0, completed: 0, cancelled: 0 };
        bookings.forEach(b => { counts[b.view.group]++; });
        document.querySelectorAll('[data-count]').forEach(el => { const n = counts[el.dataset.count]; el.textContent = n ? '(' + n + ')' : ''; });
        document.querySelectorAll('[data-tab]').forEach(b => b.setAttribute('aria-selected', String(b.dataset.tab === tab)));
        const rows = bookings.filter(b => b.view.group === tab);
        if (!rows.length) {
            const text = { upcoming: 'No upcoming bookings on this device yet.', completed: 'Completed stays will show here.', cancelled: 'No cancelled bookings.' }[tab];
            list.innerHTML = `<div class="bk-empty mb-card"><span class="material-symbols-outlined">${tab === 'cancelled' ? 'event_busy' : 'luggage'}</span><b>${text}</b>
                ${tab === 'upcoming' ? '<p class="bk-muted">Make a booking, or find one below with your reference and email.</p>' : ''}</div>`;
            return;
        }
        list.innerHTML = rows.map(cardHtml).join('');
    }

    function cardHtml(b) {
        const v = b.view;
        const dates = v.check_out ? `${S.fmt(v.check_in)} – ${S.fmt(v.check_out)}` : S.fmt(v.check_in);
        const extra = [v.nights ? v.nights + (v.nights === 1 ? ' night' : ' nights') : '', v.guests ? v.guests + (v.guests === 1 ? ' guest' : ' guests') : ''].filter(Boolean).join(' · ');
        return `<article class="mb-card">
            <div class="mb-card-top">
                <span class="bk-opt-ic"><span class="material-symbols-outlined">${S.SERVICE_ICON[v.service] || 'hotel'}</span></span>
                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-2"><b>${S.esc(v.title)}</b>${S.statusBadge(v.status)}</div>
                    <span class="bk-muted block mt-0.5">${S.esc(dates)}${extra ? ' · ' + S.esc(extra) : ''}</span>
                    <span class="flex items-center justify-between mt-2 text-sm"><span class="bk-muted">${S.esc(v.ref)}</span><strong>${S.money(v.total)}</strong></span>
                    ${v.status === 'Cancelled' && v.cancel_reason ? `<span class="bk-muted block mt-1">Reason: ${S.esc(v.cancel_reason)}</span>` : ''}
                </div>
            </div>
            <div class="mb-card-actions">
                ${v.status !== 'Cancelled' ? `<button type="button" class="bk-btn" data-ticket="${S.esc(v.ref)}"><span class="material-symbols-outlined">qr_code_2</span> View ticket</button>` : ''}
                ${v.can_cancel ? `<button type="button" class="bk-btn ghost" data-cancel="${S.esc(v.ref)}">Cancel</button>` : ''}
                ${v.status === 'Cancelled' || v.group === 'completed' ? `<button type="button" class="bk-btn ghost" data-forget="${S.esc(v.ref)}">Remove from this device</button>` : ''}
            </div>
        </article>`;
    }

    function upsert(view, email) {
        bookings = bookings.filter(b => b.view.ref !== view.ref);
        bookings.push({ view, email });
        bookings.sort((a, b) => a.view.check_in < b.view.check_in ? -1 : 1);
    }

    function loadSaved() {
        const saved = S.saved.all();
        if (!saved.length) { render(); return; }
        list.innerHTML = saved.slice(0, 3).map(() => '<div class="bk-skel"></div>').join('');
        Promise.all(saved.map(s => S.api({ action: 'lookup_booking', ref: s.ref, email: s.email })
            .then(j => { if (j.success) upsert(j.booking, s.email); else if (/could not find/i.test(j.message || '')) S.saved.remove(s.ref); })
            .catch(() => {})))
            .then(render);
    }

    document.querySelector('.mb-tabs').addEventListener('click', e => {
        const b = e.target.closest('[data-tab]'); if (!b) return;
        tab = b.dataset.tab; render();
    });

    list.addEventListener('click', e => {
        const t = e.target.closest('[data-ticket]'), c = e.target.closest('[data-cancel]'), f = e.target.closest('[data-forget]');
        if (t) showTicket(t.dataset.ticket);
        if (c) askCancel(c.dataset.cancel);
        if (f) { S.saved.remove(f.dataset.forget); bookings = bookings.filter(b => b.view.ref !== f.dataset.forget); render(); }
    });

    /* ---------- find ---------- */
    $('mb-find').addEventListener('submit', e => {
        e.preventDefault();
        const form = e.target, msg = $('mb-find-msg'), btn = form.querySelector('button');
        const ref = form.ref.value.trim(), email = form.email.value.trim();
        msg.hidden = true;
        if (!ref || !email) { msg.textContent = 'Enter your booking reference and email.'; msg.hidden = false; return; }
        btn.disabled = true; btn.textContent = 'Finding…';
        S.api({ action: 'lookup_booking', ref, email })
            .then(j => {
                if (!j.success) { msg.textContent = j.message; msg.hidden = false; return; }
                S.saved.add(j.booking.ref, email);
                upsert(j.booking, email.toLowerCase());
                tab = j.booking.group; render();
                form.reset();
                showTicket(j.booking.ref);
            })
            .catch(() => { msg.textContent = 'Connection problem. Please try again.'; msg.hidden = false; })
            .finally(() => { btn.disabled = false; btn.textContent = 'Find'; });
    });

    /* ---------- ticket ---------- */
    function showTicket(ref) {
        const b = bookings.find(x => x.view.ref === ref); if (!b) return;
        $('mb-ticket').innerHTML = S.ticketHtml(b.view);
        const v = b.view;
        $('mb-ticket-note').textContent = v.check_out
            ? `Check-in from ${v.checkin_time} · check-out by ${v.checkout_time}` : '';
        openSheet('mb-ticket-sheet');
        S.drawQr($('mb-ticket'));
    }

    /* ---------- cancel ---------- */
    function askCancel(ref) {
        cancelling = bookings.find(x => x.view.ref === ref); if (!cancelling) return;
        $('mb-cancel-sub').textContent = cancelling.view.ref + ' · ' + cancelling.view.title;
        $('mb-cancel-msg').hidden = true;
        $('mb-cancel-form').reset();
        openSheet('mb-cancel-sheet');
    }
    $('mb-cancel-form').addEventListener('submit', e => {
        e.preventDefault();
        if (!cancelling) return;
        const f = e.target, btn = $('mb-cancel-go'), msg = $('mb-cancel-msg');
        let reason = (f.querySelector('[name="reason"]:checked') || {}).value || '';
        const other = f.other.value.trim();
        if (reason === 'other') reason = other || 'Another reason';
        else if (other) reason += ' – ' + other;
        btn.disabled = true; btn.textContent = 'Cancelling…';
        S.api({ action: 'cancel_booking', ref: cancelling.view.ref, email: cancelling.email, reason })
            .then(j => {
                if (j.booking) upsert(j.booking, cancelling.email);
                if (!j.success) { msg.textContent = j.message; msg.hidden = false; render(); return; }
                closeSheet($('mb-cancel-sheet'));
                $('mb-done-text').textContent = `${j.booking.ref} has been cancelled. You can make a new booking at any time.`;
                tab = 'cancelled'; render();
                openSheet('mb-done-sheet');
            })
            .catch(() => { msg.textContent = 'Connection problem. Please try again.'; msg.hidden = false; })
            .finally(() => { btn.disabled = false; btn.textContent = 'Yes, cancel'; });
    });

    loadSaved();
})();
