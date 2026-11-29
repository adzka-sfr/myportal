<link rel="stylesheet" href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}">
<style>
.flatpickr-calendar{font-family:inherit;border-radius:12px;box-shadow:var(--shadow)}
.flatpickr-day.selected,.flatpickr-day.selected:hover{background:var(--green);border-color:var(--green)}
.hn-dialog input.flatpickr-input{cursor:pointer}
.hn-dialog input.flatpickr-input.is-locked{cursor:not-allowed}
.hn-dialog .flatpickr-wrapper{display:block;width:100%}
.hn-dialog .flatpickr-wrapper input{width:100%;box-sizing:border-box}
.hn-dialog .flatpickr-calendar.static{left:0}
</style>
<script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}"></script>
<script src="{{ asset('vendor/flatpickr/id.js') }}"></script>
<script>
(function () {
    var today = @json(now()->toDateString());
    var urls = {
        occupy: @json(route('apps.hunian.rooms.occupy', ['room' => '__ID__'])),
        'occupancy-edit': @json(route('apps.hunian.occupancies.update', ['occupancy' => '__ID__'])),
        pay: @json(route('apps.hunian.occupancies.pay', ['occupancy' => '__ID__'])),
        maintenance: @json(route('apps.hunian.rooms.maintenance.start', ['room' => '__ID__'])),
        log: @json(route('apps.hunian.occupancies.payments.index', ['occupancy' => '__ID__'])),
    };
    var units = { daily: 'hari', weekly: 'minggu', monthly: 'bulan', yearly: 'tahun' };
    var d = {
        occupancy: document.getElementById('occupancy-dialog'),
        pay: document.getElementById('pay-dialog'),
        log: document.getElementById('log-dialog'),
        maintenance: document.getElementById('maintenance-dialog'),
    };
    var of = document.getElementById('occupancy-form');
    var pf = document.getElementById('pay-form');
    var mode = document.getElementById('occupancy-mode');
    var modeWrap = document.getElementById('occupancy-mode-wrap');
    var activeFlag = document.getElementById('occupancy-active');
    var method = document.getElementById('occupancy-method');
    var occBox = of.querySelector('[data-period]');
    var payBox = pf.querySelector('[data-period]');
    var $tenant = window.jQuery('#occupancy-tenant');

    // Semua input tanggal memakai flatpickr; nilai form tetap Y-m-d, tampilan j M Y.
    document.querySelectorAll('.hn-dialog input[type=date]').forEach(function (input) {
        var fp = window.flatpickr(input, {
            locale: 'id',
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'j M Y',
            allowInput: true,
            disableMobile: true,
            static: true,
        });
        // Bukan readonly agar validasi required tetap jalan, tapi isian hanya lewat kalender.
        ['beforeinput', 'paste', 'drop'].forEach(function (evt) {
            fp.altInput.addEventListener(evt, function (e) { e.preventDefault(); });
        });
        fp.altInput.setAttribute('inputmode', 'none');
        fp.altInput.setAttribute('autocomplete', 'off');
    });
    // Tanggal mulai pembayaran selalu menyambung dari terbayar terakhir; readonly agar tetap terkirim.
    var startFp = pf.period_start._flatpickr;
    startFp.set('clickOpens', false);
    startFp.altInput.readOnly = true;
    startFp.altInput.classList.add('is-locked');
    function setDate(input, value) { input._flatpickr.setDate(value || null, false); }
    function setRequired(input, on) { input.required = on; input._flatpickr.altInput.required = on; }
    function setMinDate(input, value) { input._flatpickr.set('minDate', value || null); }

    // Penghuni lama tanpa tautan tenant ditampilkan memakai nama salinannya (select terkunci).
    function setTenant(p) {
        var value = '';
        $tenant.find('option[data-extra]').remove();
        if (p) {
            value = p.tenant_id ? String(p.tenant_id) : (p.status === 'active' ? '__legacy' : '');
            var exists = $tenant.find('option').filter(function () { return this.value === value; }).length > 0;
            if (value && !exists) $tenant.append(window.jQuery('<option>').attr('data-extra', '1').val(value).text(p.occupant_name));
        }
        $tenant.val(value).trigger('change');
    }

    function url(type, id) { return urls[type].replace('__ID__', id); }
    function parseDate(s) { var p = s.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
    function fmt(dt) { return dt.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }); }
    function money(n) { return 'Rp ' + n.toLocaleString('id-ID'); }

    function addMonths(dt, n) {
        var r = new Date(dt.getFullYear(), dt.getMonth() + n, 1);
        var last = new Date(r.getFullYear(), r.getMonth() + 1, 0).getDate();
        r.setDate(Math.min(dt.getDate(), last));
        return r;
    }

    function periodEnd(type, qty, start, endStr) {
        if (type === 'custom') return endStr ? parseDate(endStr) : null;
        if (!(qty > 0)) return null;
        if (type === 'daily') return new Date(start.getFullYear(), start.getMonth(), start.getDate() + qty);
        if (type === 'weekly') return new Date(start.getFullYear(), start.getMonth(), start.getDate() + qty * 7);
        return addMonths(start, type === 'monthly' ? qty : qty * 12);
    }

    // Bantuan tampilan: bulanan/tahunan sama dengan nominal otomatis server; lainnya perkiraan harga ÷ 30 hari.
    function renderTotal(box, type, qty, rent, startVal, endVal, discount) {
        var el = box.querySelector('[data-total]');
        var total = null, detail = '', approx = false, perDay = rent / 30;
        if (rent > 0) {
            if (type === 'monthly' && qty > 0) { total = rent * qty; detail = qty + ' bulan × ' + money(rent); }
            else if (type === 'yearly' && qty > 0) { total = rent * 12 * qty; detail = qty + ' tahun × 12 bulan × ' + money(rent); }
            else if (type === 'weekly' && qty > 0) { total = perDay * 7 * qty; detail = qty + ' minggu × 7 hari × ' + money(Math.round(perDay)); approx = true; }
            else if (type === 'daily' && qty > 0) { total = perDay * qty; detail = qty + ' hari × ' + money(Math.round(perDay)); approx = true; }
            else if (type === 'custom' && startVal && endVal) {
                var days = Math.round((parseDate(endVal) - parseDate(startVal)) / 864e5);
                if (days > 0) { total = perDay * days; detail = days + ' hari × ' + money(Math.round(perDay)); approx = true; }
            }
        }
        el.hidden = total === null;
        if (total === null) return;
        el.innerHTML = '<span>' + (approx ? 'Perkiraan total yang harus dibayar' : 'Total yang harus dibayar') + '</span><strong></strong><small></small>';
        el.querySelector('strong').textContent = money(Math.max(0, Math.round(total) - discount));
        el.querySelector('small').textContent = detail + (discount > 0 ? ' − potongan ' + money(discount) : '') + (approx ? ' (harga sewa bulanan ÷ 30 hari)' : '');
    }

    // Pratinjau hanya bantuan tampilan; server menghitung ulang tanggal dan nominal.
    function syncPeriod(box) {
        var form = box.closest('form');
        var type = box.querySelector('[name=period_type]').value;
        var qtyInput = box.querySelector('[name=period_qty]');
        var endInput = box.querySelector('[name=period_end]');
        var custom = type === 'custom', shown = !box.hidden;
        box.querySelector('[data-qty]').hidden = custom;
        box.querySelector('[data-end]').hidden = !custom;
        if (!custom) box.querySelector('[data-unit]').textContent = units[type];

        var qty = parseInt(qtyInput.value, 10);
        var rent = form.elements.rent_price ? parseInt(form.elements.rent_price.value, 10) || 0 : parseInt(box.dataset.rent, 10) || 0;
        var discount = parseInt(box.querySelector('[name=discount]').value, 10) || 0;

        qtyInput.required = shown && !custom;
        setRequired(endInput, shown && custom);

        var startVal = form.elements[box.dataset.start].value;
        renderTotal(box, type, qty, rent, startVal, endInput.value, discount);
        var preview = box.querySelector('[data-preview]');
        if (!startVal) { preview.textContent = 'Isi tanggal mulai untuk melihat periode.'; return; }
        var start = parseDate(startVal), end = periodEnd(type, qty, start, endInput.value);
        preview.textContent = end ? 'Periode ' + fmt(start) + ' → terbayar sampai ' + fmt(end) : '';
    }

    function resetPeriod(box) {
        box.querySelector('[name=period_type]').value = 'monthly';
        box.querySelector('[name=period_qty]').value = 1;
        setDate(box.querySelector('[name=period_end]'), '');
        box.querySelector('[name=discount]').value = '';
        box.querySelector('[name=proof]').value = '';
    }

    [of, pf].forEach(function (form) {
        var box = form.querySelector('[data-period]');
        ['input', 'change'].forEach(function (evt) {
            form.addEventListener(evt, function (e) { if (e.target.name !== 'proof') syncPeriod(box); });
        });
    });

    function syncMode() {
        var editActive = activeFlag.value === '1';
        var isActive = mode.disabled || mode.value === 'active';
        occBox.hidden = !(isActive && !editActive);
        of.querySelector('[data-edit-only]').hidden = !editActive;
        setRequired(of.check_in_date, isActive);
        syncPeriod(occBox);
    }

    function lockMode(locked) {
        activeFlag.value = locked ? '1' : '';
        mode.disabled = locked;
        modeWrap.hidden = locked;
        $tenant.prop('disabled', locked);
        $tenant[0].required = !locked;
        syncMode();
    }

    function openOccupy(p) {
        of.action = url('occupy', p.id);
        method.disabled = true;
        document.getElementById('occupancy-dialog-type').value = 'occupy';
        document.getElementById('occupancy-target').value = p.id;
        document.getElementById('occupancy-title').textContent = (p.mode === 'reserved' ? 'Booking kamar ' : 'Check-in kamar ') + p.room_number;
        of.notes.value = '';
        setTenant(null);
        setDate(of.check_in_date, p.mode === 'active' ? today : '');
        setDate(of.paid_until, '');
        of.rent_price.value = p.price;
        of.rent_price.readOnly = true;
        resetPeriod(occBox);
        mode.value = p.mode;
        lockMode(false);
        d.occupancy.showModal();
    }

    function openEdit(p) {
        of.action = url('occupancy-edit', p.id);
        method.disabled = false;
        document.getElementById('occupancy-dialog-type').value = 'occupancy-edit';
        document.getElementById('occupancy-target').value = p.id;
        document.getElementById('occupancy-title').textContent = (p.activate ? 'Check-in booking kamar ' : 'Ubah penghuni kamar ') + p.room_number;
        of.notes.value = p.notes || '';
        setTenant(p);
        setDate(of.check_in_date, p.activate ? today : p.check_in_date);
        setDate(of.paid_until, p.paid_until);
        of.rent_price.value = p.rent_price;
        of.rent_price.readOnly = false;
        resetPeriod(occBox);
        mode.value = p.activate ? 'active' : p.status;
        lockMode(p.status === 'active');
        d.occupancy.showModal();
    }

    function openPay(p) {
        pf.action = url('pay', p.id);
        document.getElementById('pay-target').value = p.id;
        document.getElementById('pay-title').textContent = 'Pembayaran kamar ' + p.room_number;
        document.getElementById('pay-info').textContent = p.name + ' · terbayar sampai ' + (p.paid_until_label || 'belum ada tanggal');
        setMinDate(pf.period_start, p.paid_until);
        setDate(pf.period_start, p.paid_until || p.check_in_date || today);
        payBox.dataset.rent = p.rent_price;
        document.getElementById('pay-rent').value = money(p.rent_price);
        resetPeriod(payBox);
        syncPeriod(payBox);
        d.pay.showModal();
    }

    function openMaintenance(p) {
        var f = document.getElementById('maintenance-form');
        f.action = url('maintenance', p.id);
        document.getElementById('maintenance-target').value = p.id;
        document.getElementById('maintenance-title').textContent = 'Perbaikan kamar ' + p.room_number;
        f.reason.value = '';
        d.maintenance.showModal();
    }

    function openLog(p) {
        var body = document.getElementById('log-body');
        document.getElementById('log-title').textContent = 'Log pembayaran kamar ' + p.room_number;
        document.getElementById('log-info').textContent = p.name;
        body.textContent = 'Memuat…';
        document.getElementById('log-dialog').showModal();

        fetch(url('log', p.id), { headers: { Accept: 'application/json' } })
            .then(function (res) { if (!res.ok) throw new Error(); return res.json(); })
            .then(function (data) {
                body.textContent = '';
                if (!data.payments.length) {
                    var empty = document.createElement('p');
                    empty.className = 'hn-empty-text';
                    empty.textContent = 'Belum ada pembayaran tercatat.';
                    body.appendChild(empty);
                    return;
                }
                var table = document.createElement('table');
                table.className = 'hn-table';
                var head = table.createTHead().insertRow();
                ['Dicatat', 'Periode', 'Potongan', 'Nominal', 'Status'].forEach(function (h) {
                    head.insertCell().outerHTML = '<th>' + h + '</th>';
                });
                var tbody = table.createTBody();
                data.payments.forEach(function (pay) {
                    var row = tbody.insertRow();
                    row.insertCell().textContent = pay.created_at || '—';
                    var period = row.insertCell();
                    period.textContent = pay.period;
                    var range = document.createElement('small');
                    range.className = 'hn-empty-text';
                    range.textContent = pay.start + ' → ' + pay.end;
                    period.appendChild(document.createElement('br'));
                    period.appendChild(range);
                    row.insertCell().textContent = pay.discount > 0 ? money(pay.discount) : '—';
                    row.insertCell().textContent = money(pay.amount);
                    var status = document.createElement('span');
                    status.className = 'hn-act' + (pay.status === 'matched' ? ' act-payment_matched' : '');
                    status.textContent = pay.status === 'matched' ? 'Match' : 'Menunggu';
                    row.insertCell().appendChild(status);
                });
                body.appendChild(table);
            })
            .catch(function () { body.textContent = 'Gagal memuat log pembayaran.'; });
    }

    function bind(attr, fn) {
        document.querySelectorAll('[' + attr + ']').forEach(function (btn) {
            btn.addEventListener('click', function () { fn(JSON.parse(btn.getAttribute(attr))); });
        });
    }
    bind('data-occupy', openOccupy);
    bind('data-edit-occupancy', openEdit);
    bind('data-pay', openPay);
    bind('data-maintenance', openMaintenance);
    bind('data-log', openLog);

    document.querySelectorAll('[data-close-dialog]').forEach(function (btn) {
        btn.addEventListener('click', function () { btn.closest('dialog').close(); });
    });
    Object.keys(d).forEach(function (k) {
        d[k].addEventListener('click', function (e) { if (e.target === d[k]) d[k].close(); });
    });
    mode.addEventListener('change', syncMode);

    // Buka kembali dialog beserta isian lama saat validasi gagal (file bukti perlu dipilih ulang).
    @if($errors->any() && old('_target'))
        (function () {
            var type = @json(old('_dialog')), id = @json(old('_target'));
            if (type === 'occupy' || type === 'occupancy-edit') {
                of.action = url(type, id);
                method.disabled = type === 'occupy';
                of.rent_price.readOnly = type === 'occupy';
                document.getElementById('occupancy-title').textContent = type === 'occupy' ? 'Penghuni kamar' : 'Ubah penghuni';
                lockMode(activeFlag.value === '1');
                d.occupancy.showModal();
            } else if (type === 'pay') {
                pf.action = url('pay', id);
                document.querySelectorAll('[data-pay]').forEach(function (btn) {
                    var p = JSON.parse(btn.getAttribute('data-pay'));
                    if (String(p.id) === String(id)) {
                        setMinDate(pf.period_start, p.paid_until);
                        document.getElementById('pay-rent').value = money(p.rent_price);
                    }
                });
                syncPeriod(payBox);
                d.pay.showModal();
            } else if (type === 'maintenance') {
                document.getElementById('maintenance-form').action = url('maintenance', id);
                d.maintenance.showModal();
            }
        })();
    @else
        syncMode();
        syncPeriod(payBox);
    @endif

    var filters = document.querySelectorAll('[data-filter]');
    filters.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var f = btn.dataset.filter, visible = 0;
            filters.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
            document.querySelectorAll('[data-room]').forEach(function (card) {
                var show = f === 'all' || card.dataset.status === f || (f === 'overdue' && card.dataset.paystate === 'overdue');
                card.hidden = !show;
                if (show) visible++;
            });
            document.querySelectorAll('[data-floor-section]').forEach(function (sec) {
                sec.hidden = !sec.querySelector('[data-room]:not([hidden])');
            });
            document.getElementById('hn-no-match').hidden = visible > 0;
        });
    });
})();
</script>
