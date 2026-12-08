/* Guest booking sheet: experience → dates & guests → choose → details → review → ticket.
   Keeps the old global API (openBookingWizard, closeBookingWizard, showStep) used across the site. */
(function () {
    const S = window.SSBook;
    const $ = id => document.getElementById(id);
    const wrap = $('booking-modal');
    if (!wrap || !S) return;

    const STEPS = [
        { title: 'Book your stay', sub: 'What would you like to book?' },
        { title: 'Select date', sub: 'Pick your dates and party size' },
        { title: 'Choose option', sub: 'Live availability' },
        { title: 'Name of reservation', sub: 'Who is the booking for?' },
        { title: 'Review booking', sub: 'Check everything before you confirm' },
        { title: 'Booking received', sub: 'Your booking ticket' },
    ];
    const RANGE = { Room: true, Hall: true, Restaurant: false, Pool: false };
    const today = S.parse(S.ymd(new Date()));
    const st = { step: 1, service: 'Room', month: null, picking: 'in', options: [], option: null, preferType: '', lastFocus: null, busy: false };

    const inIn = $('wiz-check-in'), inOut = $('wiz-check-out'), inGuests = $('wiz-guests');
    const service = () => (document.querySelector('[name="service"]:checked') || {}).value || 'Room';
    const isRange = () => RANGE[service()] !== false;
    const guests = () => Math.max(1, Math.min(20, parseInt(inGuests.value, 10) || 1));
    const nights = () => (isRange() && inOut.value) ? Math.round((S.parse(inOut.value) - S.parse(inIn.value)) / 864e5) : 0;

    /* ---------- sheet open / close ---------- */
    window.openBookingWizard = function (preset, roomType) {
        st.lastFocus = document.activeElement;
        st.preferType = roomType || '';
        st.month = null; st.picking = 'in';
        if (preset) {
            const r = document.querySelector(`[name="service"][value="${preset}"]`);
            if (r && !r.disabled) r.checked = true;
        }
        wrap.hidden = false;
        document.documentElement.style.overflow = 'hidden';
        showStep(preset ? 2 : 1);
    };
    window.closeBookingWizard = function () {
        wrap.hidden = true;
        document.documentElement.style.overflow = '';
        if (st.step === 6) resetForm();
        if (st.lastFocus && st.lastFocus.focus) st.lastFocus.focus();
    };
    wrap.addEventListener('keydown', e => {
        if (e.key === 'Escape' && !st.busy) { e.preventDefault(); window.closeBookingWizard(); }
    });

    function resetForm() {
        ['wiz-first-name', 'wiz-last-name', 'wiz-email', 'wiz-phone'].forEach(id => { $(id).value = ''; });
        st.option = null;
    }

    /* ---------- step rendering ---------- */
    window.showStep = showStep;
    function showStep(n) {
        st.step = n;
        document.querySelectorAll('#booking-modal .wizard-step').forEach(el => { el.hidden = el.id !== 'step-' + n; });
        $('wizard-title').textContent = n === 2 && !isRange() ? 'Select date' : STEPS[n - 1].title;
        $('wizard-subtitle').textContent = STEPS[n - 1].sub;
        document.querySelectorAll('#wizard-steps span').forEach((s, i) => s.classList.toggle('on', i < Math.min(n, 5)));
        $('wiz-btn-back').hidden = n === 1 || n === 6;
        $('wizard-steps').hidden = n === 6;
        $('wiz-foot').hidden = n === 6;
        if (n === 2) renderDates();
        if (n === 3) loadOptions();
        if (n === 5) renderReview();
        updateFoot();
        $('wiz-body').scrollTop = 0;
        const h = $('wizard-title'); if (h) h.focus({ preventScroll: true });
    }

    function updateFoot() {
        const btn = $('wiz-btn-next'), tot = $('wiz-foot-total');
        let label = 'Continue', total = null, disabled = false;
        if (st.step === 2) { disabled = isRange() && !inOut.value; total = isRange() && nights() ? nights() + (nights() === 1 ? ' night' : ' nights') + ' · ' + guests() + (guests() === 1 ? ' guest' : ' guests') : null; }
        if (st.step === 3) { disabled = !st.option; }
        if (st.step >= 3 && st.option) total = S.money(st.option.total_price);
        if (st.step === 5) label = 'Confirm booking';
        btn.innerHTML = st.busy ? '<span class="material-symbols-outlined animate-spin">progress_activity</span> Booking…' : label + (st.step === 5 ? '' : ' <span class="material-symbols-outlined">arrow_forward</span>');
        btn.disabled = disabled || st.busy;
        tot.innerHTML = total ? `<small>${st.step >= 3 ? 'Total' : 'Your stay'}</small><strong>${total}</strong>` : '';
    }

    /* ---------- step 2: calendar ---------- */
    function renderDates() {
        if (!inIn.value || S.parse(inIn.value) < today) inIn.value = S.ymd(today);
        if (isRange()) {
            if (!inOut.value || S.parse(inOut.value) <= S.parse(inIn.value)) { const d = S.parse(inIn.value); d.setDate(d.getDate() + 1); inOut.value = S.ymd(d); }
        }
        if (!st.month) { const d = S.parse(inIn.value); st.month = new Date(d.getFullYear(), d.getMonth(), 1); }
        $('wiz-dates').classList.toggle('single', !isRange());
        $('wiz-out-box').hidden = !isRange();
        $('wiz-in-label').textContent = isRange() ? (service() === 'Hall' ? 'Event starts' : 'Check-in') : 'Date';
        $('wiz-out-label').textContent = service() === 'Hall' ? 'Event ends' : 'Check-out';
        $('wiz-in-val').textContent = S.fmt(inIn.value, true);
        $('wiz-out-val').textContent = inOut.value ? S.fmt(inOut.value, true) : 'Select date';
        $('wiz-in-box').classList.toggle('active', isRange() && st.picking === 'in');
        $('wiz-out-box').classList.toggle('active', isRange() && st.picking === 'out');
        $('wiz-guest-out').textContent = guests();
        $('wiz-guest-minus').disabled = guests() <= 1;
        $('wiz-guest-plus').disabled = guests() >= 20;
        $('wiz-guest-hint').textContent = service() === 'Hall' ? 'Expected attendees' : service() === 'Restaurant' ? 'People at the table' : 'Adults and children';
        renderCalendar();
        updateFoot();
    }

    function renderCalendar() {
        const m = st.month, y = m.getFullYear(), mo = m.getMonth();
        $('wiz-cal-month').textContent = new Date(y, mo, 1).toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
        $('wiz-cal-prev').disabled = y === today.getFullYear() && mo <= today.getMonth();
        const first = new Date(y, mo, 1).getDay(), days = new Date(y, mo + 1, 0).getDate();
        const a = inIn.value, b = isRange() ? inOut.value : '';
        let html = S.DAYS.map(d => `<span class="dow">${d.slice(0, 2)}</span>`).join('');
        for (let i = 0; i < first; i++) html += '<span></span>';
        for (let d = 1; d <= days; d++) {
            const date = new Date(y, mo, d), key = S.ymd(date);
            const cls = ['bk-day'];
            if (key === S.ymd(today)) cls.push('today');
            if (key === a) cls.push('start');
            if (key === (b || a)) cls.push('end');
            if (b && key > a && key < b) cls.push('in-range');
            const label = date.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' });
            html += `<button type="button" class="${cls.join(' ')}" data-day="${key}" ${date < today ? 'disabled' : ''} aria-label="${label}" aria-pressed="${key === a || key === b}"><span>${d}</span></button>`;
        }
        $('wiz-cal-grid').innerHTML = html;
    }

    $('wiz-cal-grid').addEventListener('click', e => {
        const btn = e.target.closest('[data-day]'); if (!btn || btn.disabled) return;
        const day = btn.dataset.day;
        if (!isRange()) { inIn.value = day; }
        else if (st.picking === 'in' || day <= inIn.value) { inIn.value = day; inOut.value = ''; st.picking = 'out'; }
        else {
            const span = Math.round((S.parse(day) - S.parse(inIn.value)) / 864e5);
            if (span > 60) { flash('Online bookings are limited to 60 nights.'); return; }
            inOut.value = day; st.picking = 'in';
        }
        renderDates();
    });
    $('wiz-cal-prev').addEventListener('click', () => { st.month = new Date(st.month.getFullYear(), st.month.getMonth() - 1, 1); renderCalendar(); });
    $('wiz-cal-next').addEventListener('click', () => { st.month = new Date(st.month.getFullYear(), st.month.getMonth() + 1, 1); renderCalendar(); });
    $('wiz-in-box').addEventListener('click', () => { st.picking = 'in'; renderDates(); });
    $('wiz-out-box').addEventListener('click', () => { st.picking = 'out'; renderDates(); });
    $('wiz-guest-minus').addEventListener('click', () => { inGuests.value = guests() - 1; renderDates(); });
    $('wiz-guest-plus').addEventListener('click', () => { inGuests.value = guests() + 1; renderDates(); });

    /* ---------- step 3: options ---------- */
    function loadOptions() {
        const box = $('step3-options');
        st.option = null;
        box.innerHTML = '<div class="bk-skel"></div><div class="bk-skel"></div><div class="bk-skel"></div>';
        updateFoot();
        S.api({ action: 'get_availability', service: service(), check_in: inIn.value, check_out: isRange() ? inOut.value : null, guests: guests() })
            .then(json => {
                if (st.step !== 3) return;
                if (!json.success) { box.innerHTML = empty('error', 'Not available', json.message); return; }
                st.options = json.options || [];
                if (!st.options.length) { box.innerHTML = empty('event_busy', 'Nothing free for those dates', 'Try other dates or a smaller party.'); return; }
                if (st.preferType) st.options.sort((x, y) => (y.type === st.preferType) - (x.type === st.preferType));
                box.innerHTML = st.options.map(optionHtml).join('');
                const first = box.querySelector('input'); if (first) { first.checked = true; pick(first.value); }
            })
            .catch(() => { if (st.step === 3) box.innerHTML = empty('wifi_off', 'Connection problem', 'We could not check availability. Please try again.'); });
    }
    function empty(icon, title, text) {
        return `<div class="bk-empty"><span class="material-symbols-outlined">${icon}</span><b>${S.esc(title)}</b><p class="bk-muted">${S.esc(text)}</p></div>`;
    }
    function photo(o) {
        if (o.image) return o.image;
        return (window.SS_ROOM_IMAGES || {})[o.type] || '';
    }
    function optionHtml(o, i) {
        const img = photo(o);
        const chips = String(o.description || '').split(',').map(s => s.trim()).filter(Boolean).slice(0, 3);
        const isRoom = service() === 'Room';
        const unit = isRoom ? '/night' : service() === 'Hall' ? '/day' : 'total';
        const price = isRoom ? o.nightly : o.total_price / (service() === 'Hall' ? Math.max(1, nights()) : 1);
        return `<label class="bk-opt">
            <input type="radio" name="target_option" value="${S.esc(o.id)}">
            <span class="bk-opt-in">
                ${img ? `<img class="bk-opt-img" src="${S.esc(img)}" alt="" loading="lazy">` : `<span class="bk-opt-ic"><span class="material-symbols-outlined">${S.SERVICE_ICON[service()]}</span></span>`}
                <span class="bk-opt-main">
                    <b>${S.esc(isRoom ? o.type : o.name)}</b>
                    <span class="meta">${isRoom ? `<span class="material-symbols-outlined">door_front</span>Room ${S.esc(o.room_number)} · <span class="material-symbols-outlined">group</span>Up to ${S.esc(o.capacity)}` : S.esc(chips.length ? '' : o.description || '')}</span>
                    ${chips.length ? `<span class="bk-chips">${chips.map(c => `<span>${S.esc(c)}</span>`).join('')}</span>` : ''}
                    <span class="bk-opt-price"><strong>${S.money(price)}</strong><small>${unit}</small></span>
                </span>
            </span>
            ${i === 0 && st.preferType && o.type === st.preferType ? '<span class="bk-opt-badge">Your pick</span>' : ''}
        </label>`;
    }
    function pick(id) { st.option = st.options.find(o => String(o.id) === String(id)) || null; updateFoot(); }
    $('step3-options').addEventListener('change', e => { if (e.target.name === 'target_option') pick(e.target.value); });

    /* ---------- step 4: details ---------- */
    function validDetails() {
        const f = $('wiz-first-name'), em = $('wiz-email'), ph = $('wiz-phone');
        let msg = '';
        [f, em, ph].forEach(x => x.removeAttribute('aria-invalid'));
        if (!f.value.trim()) { msg = 'Please enter your first name.'; f.setAttribute('aria-invalid', 'true'); }
        else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em.value.trim())) { msg = 'Please enter a valid email address.'; em.setAttribute('aria-invalid', 'true'); }
        else if (ph.value.replace(/\D/g, '').length < 9) { msg = 'Please enter a phone number we can reach you on.'; ph.setAttribute('aria-invalid', 'true'); }
        $('wiz-detail-error').textContent = msg;
        $('wiz-detail-error').hidden = !msg;
        if (msg) (document.querySelector('#step-4 [aria-invalid="true"]') || f).focus();
        return !msg;
    }

    /* ---------- step 5: review ---------- */
    function renderReview() {
        const o = st.option || {}, img = photo(o), sv = service(), n = nights();
        const isRoom = sv === 'Room';
        const rows = [];
        if (isRange()) {
            rows.push([sv === 'Hall' ? 'Starts' : 'Check-in', S.esc(S.fmt(inIn.value, true))]);
            rows.push([sv === 'Hall' ? 'Ends' : 'Check-out', S.esc(S.fmt(inOut.value, true))]);
        } else rows.push(['Date', S.esc(S.fmt(inIn.value, true))]);
        rows.push(['Guests', String(guests())]);
        rows.push(['Name', S.esc(($('wiz-first-name').value + ' ' + $('wiz-last-name').value).trim())]);
        rows.push(['Phone', S.esc($('wiz-phone').value.trim())]);
        if (isRoom && n) rows.push([S.money(o.nightly) + ' × ' + n + (n === 1 ? ' night' : ' nights'), S.money(o.total_price)]);
        $('wiz-review').innerHTML = `
            <div class="bk-sum-card">
                ${img ? `<img src="${S.esc(img)}" alt="">` : `<span class="bk-opt-ic"><span class="material-symbols-outlined">${S.SERVICE_ICON[sv]}</span></span>`}
                <div><b>${S.esc(isRoom ? o.type : o.name)}</b><span class="bk-muted">${S.esc(window.BRAND.name)}${isRoom ? ' · Room ' + S.esc(o.room_number) : ''}</span></div>
            </div>
            <dl class="bk-rows">
                ${rows.map(([k, v]) => `<div><dt>${k}</dt><dd>${v}</dd></div>`).join('')}
                <div class="total"><dt>Total</dt><dd>${S.money(o.total_price)}</dd></div>
            </dl>
            <div class="bk-note"><span class="material-symbols-outlined">payments</span>
                <span>No payment is taken now. You pay at the hotel, and our front desk will confirm your booking by phone or email.</span></div>`;
    }

    /* ---------- submit ---------- */
    function submit() {
        if (st.busy) return;
        st.busy = true; updateFoot();
        const sv = service(), o = st.option || {};
        const first = $('wiz-first-name').value.trim(), last = $('wiz-last-name').value.trim();
        const email = $('wiz-email').value.trim(), phone = $('wiz-phone').value.trim();
        S.api({ action: 'book', service: sv, target_id: o.id || null, check_in: inIn.value, check_out: isRange() ? inOut.value : null, guests: guests(), first_name: first, last_name: last, email, phone })
            .then(json => {
                if (!json.success) { flash(json.message || 'We could not complete the booking.'); if (/booked|available/i.test(json.message || '')) showStep(3); return; }
                S.saved.add(json.ref, email);
                const t = {
                    ref: json.ref, title: sv === 'Room' ? o.type + ' · Room ' + o.room_number : o.name, service: sv,
                    guest_name: (first + ' ' + last).trim(), check_in: inIn.value, check_out: isRange() ? inOut.value : null,
                    guests: guests(), total: json.total, status: 'Pending',
                };
                $('wiz-ticket').innerHTML = S.ticketHtml(t);
                $('wiz-success-name').textContent = first;
                $('wiz-success-cancel').textContent = json.can_cancel
                    ? `Plans changed? You can cancel online from My booking up to ${json.cancel_hours} hours before arrival.` : '';
                showStep(6);
                S.drawQr($('wiz-ticket'));
            })
            .catch(() => flash('Unable to reach the server. Please check your connection and try again.'))
            .finally(() => { st.busy = false; updateFoot(); });
    }

    function flash(msg) {
        const el = $('wiz-flash');
        el.textContent = msg; el.hidden = false;
        clearTimeout(flash.t); flash.t = setTimeout(() => { el.hidden = true; }, 6000);
    }

    /* ---------- navigation ---------- */
    window.wizardGoNext = function () {
        $('wiz-flash').hidden = true;
        if (st.step === 1) { st.month = null; st.picking = 'in'; return showStep(2); }
        if (st.step === 2) { if (isRange() && !inOut.value) return flash('Please choose your check-out date.'); return showStep(3); }
        if (st.step === 3) { if (!st.option) return; return showStep(4); }
        if (st.step === 4) { if (validDetails()) showStep(5); return; }
        if (st.step === 5) return submit();
    };
    window.wizardGoBack = function () { if (st.step > 1 && st.step < 6 && !st.busy) showStep(st.step - 1); };
    $('wiz-btn-next').addEventListener('click', window.wizardGoNext);
    $('wiz-btn-back').addEventListener('click', window.wizardGoBack);
    document.querySelectorAll('[data-wiz-close]').forEach(b => b.addEventListener('click', () => { if (!st.busy) window.closeBookingWizard(); }));
    $('wiz-print').addEventListener('click', () => window.print());
    document.querySelectorAll('[name="service"]').forEach(r => r.addEventListener('change', () => { st.month = null; st.picking = 'in'; }));
    $('step-1').addEventListener('dblclick', e => { if (e.target.closest('.bk-tile')) window.wizardGoNext(); });
    $('step-4').addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); window.wizardGoNext(); } });

    if (new URLSearchParams(location.search).get('book') === 'true') setTimeout(() => window.openBookingWizard(), 300);
})();
