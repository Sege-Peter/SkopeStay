/* Shared helpers for the booking sheet (index) and the My booking page. */
(function () {
    const B = window.BRAND || { currency: 'KSh', name: 'Hotel', short: 'Hotel' };
    const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    // One list per hotel: key on the folder the page lives in (/h/<slug>/ or the app root)
    const STORE = 'ss_bookings:' + location.pathname.replace(/[^/]*$/, '');

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const money = n => esc(B.currency) + ' ' + Number(n || 0).toLocaleString('en-GB', { maximumFractionDigits: 0 });
    const parse = ymd => { const [y, m, d] = String(ymd).split('-').map(Number); return new Date(y, m - 1, d); };
    const ymd = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    const fmt = (s, withDay) => { if (!s) return '—'; const d = parse(s); return (withDay ? DAYS[d.getDay()] + ', ' : '') + d.getDate() + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear(); };
    const SERVICE_ICON = { Room: 'king_bed', Hall: 'event_seat', Restaurant: 'restaurant', Pool: 'pool' };
    const STATUS = {
        Pending: ['pending', 'Awaiting confirmation'], Active: ['active', 'Confirmed'],
        CheckedOut: ['done', 'Completed'], Cancelled: ['cancelled', 'Cancelled'],
    };
    const statusBadge = st => { const [c, t] = STATUS[st] || ['pending', st]; return `<span class="bk-status ${c}">${esc(t)}</span>`; };
    const cleanRef = r => String(r || '').replace(/^#/, '');

    function ticketHtml(t) {
        const single = !t.check_out;
        return `
        <div class="bk-ticket" data-ticket>
            <div class="bk-ticket-top">
                <div><small>${esc(B.name)}</small><b>${esc(t.title)}</b></div>
                ${statusBadge(t.status || 'Pending')}
            </div>
            <div class="bk-ticket-grid">
                <div><small>Guest</small><b>${esc(t.guest_name)}</b></div>
                <div><small>Booking ref</small><b>${esc(cleanRef(t.ref))}</b></div>
                <div><small>${single ? 'Date' : 'Check-in'}</small><b>${fmt(t.check_in)}</b></div>
                ${single ? `<div><small>Service</small><b>${esc(t.service)}</b></div>` : `<div><small>Check-out</small><b>${fmt(t.check_out)}</b></div>`}
                <div><small>Guests</small><b>${t.guests ? esc(t.guests) : '—'}</b></div>
                <div><small>Total</small><b>${money(t.total)}</b></div>
            </div>
            <div class="bk-ticket-cut"><i></i><i></i></div>
            <div class="bk-ticket-qr">
                <div class="qr" data-qr="${esc(B.short + ' booking ' + cleanRef(t.ref))}" role="img" aria-label="QR code for booking ${esc(cleanRef(t.ref))}"></div>
                <span class="ref">${esc(cleanRef(t.ref))}</span>
                <span class="bk-muted">Show this at reception</span>
            </div>
        </div>`;
    }

    function drawQr(root) {
        (root || document).querySelectorAll('[data-qr]').forEach(el => {
            if (el.dataset.drawn || typeof QRCode === 'undefined') return;
            el.dataset.drawn = '1';
            new QRCode(el, { text: el.dataset.qr, width: 256, height: 256, colorDark: B.primary || '#000000', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M });
        });
    }

    // Bookings made on this device (reference + email only) so guests can find them again.
    const saved = {
        all() { try { return JSON.parse(localStorage.getItem(STORE) || '[]'); } catch (e) { return []; } },
        add(ref, email) {
            const list = saved.all().filter(b => cleanRef(b.ref) !== cleanRef(ref));
            list.unshift({ ref: cleanRef(ref), email: String(email).toLowerCase() });
            try { localStorage.setItem(STORE, JSON.stringify(list.slice(0, 12))); } catch (e) {}
        },
        remove(ref) {
            try { localStorage.setItem(STORE, JSON.stringify(saved.all().filter(b => cleanRef(b.ref) !== cleanRef(ref)))); } catch (e) {}
        },
    };

    function api(payload) {
        return fetch('api/public.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
            .then(r => r.json());
    }

    window.SSBook = { esc, money, parse, ymd, fmt, MONTHS, DAYS, SERVICE_ICON, statusBadge, cleanRef, ticketHtml, drawQr, saved, api };
})();
