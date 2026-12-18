/*
 * Data realtime Gema Senja Fest.
 * Browser mengecek perubahan ke server tiap ±3 detik (polling) lewat endpoint /live/*.
 * - Berhenti otomatis saat tab tidak dibuka, langsung cek lagi saat tab dibuka.
 * - Pakai ETag: kalau data tidak berubah, server hanya membalas 304 (tanpa isi).
 * - Kalau koneksi gagal, jeda bertambah pelan-pelan (maks 20 detik) lalu coba lagi.
 */
(function () {
    'use strict';

    var INTERVAL = 3000;
    var MAX_BACKOFF = 20000;

    var body = document.body;
    var statusEl = document.querySelector('[data-live-status]');
    var tasks = [];
    var timer = null, running = false, failures = 0, stopped = false;

    function $$(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }
    function fmt(n) { return Number(n).toLocaleString('id-ID'); }

    // efek kecil saat angka/isi berubah (pakai anime.js kalau ada)
    function pop(el) {
        if (!el) return;
        if (window.anime && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            window.anime.animate(el, { scale: [1.35, 1], ease: window.anime.spring({ bounce: .5, duration: 600 }) });
        } else {
            el.classList.remove('field-flash'); void el.offsetWidth; el.classList.add('field-flash');
        }
    }
    function setText(el, text) {
        if (!el || el.textContent === String(text)) return false;
        el.textContent = text;
        pop(el);
        return true;
    }

    function setStatus(ok) {
        if (!statusEl) return;
        statusEl.hidden = false;
        statusEl.classList.toggle('is-off', !ok);
        statusEl.textContent = ok ? 'Live' : 'Menyambung…';
        statusEl.title = ok ? 'Data diperbarui otomatis' : 'Koneksi terputus, mencoba lagi';
    }

    // Satu "tugas" = satu endpoint yang dicek berkala
    function addTask(url, onData, onMissing) {
        var task = { url: url, etag: null, onData: onData, onMissing: onMissing, done: false };
        tasks.push(task);
        return task;
    }

    function runTask(task) {
        if (task.done) return Promise.resolve();
        var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        if (task.etag) headers['If-None-Match'] = task.etag;

        return fetch(task.url, { headers: headers, credentials: 'same-origin', cache: 'no-store' })
            .then(function (res) {
                if (res.status === 304) return;
                if (res.status === 401 || res.status === 419) { stopped = true; return; } // sesi habis
                if (res.status === 404 || res.status === 403) {
                    task.done = true;
                    if (task.onMissing) task.onMissing(res.status);
                    return;
                }
                if (!res.ok) throw new Error('HTTP ' + res.status);
                task.etag = res.headers.get('ETag');
                return res.json().then(task.onData);
            });
    }

    function tick() {
        timer = null;
        if (running || stopped || document.hidden) return;
        running = true;
        Promise.all(tasks.map(runTask))
            .then(function () { failures = 0; setStatus(true); })
            .catch(function () { failures++; setStatus(false); })
            .then(function () {
                running = false;
                if (stopped) { if (statusEl) statusEl.hidden = true; return; }
                schedule(failures ? Math.min(INTERVAL * Math.pow(2, failures), MAX_BACKOFF) : INTERVAL);
            });
    }
    function schedule(ms) {
        if (timer) clearTimeout(timer);
        timer = setTimeout(tick, ms);
    }
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) schedule(0); // tab dibuka lagi -> langsung cek
    });

    function banner(target, text, danger, action) {
        var el = document.querySelector('.live-banner');
        if (!el) {
            el = document.createElement('p');
            el.className = 'live-banner';
            el.setAttribute('role', 'status');
            target.parentNode.insertBefore(el, target);
        }
        el.classList.toggle('is-danger', !!danger);
        el.textContent = text;
        if (action) {
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = action.label;
            b.addEventListener('click', action.run);
            el.appendChild(b);
        }
        pop(el);
    }

    /* ---------- 1. Statistik: tiket terpesan per zona, total, dan jumlah tiket saya ---------- */
    if (body.dataset.liveStats) {
        addTask(body.dataset.liveStats, function (d) {
            $$('[data-live-total]').forEach(function (el) { setText(el, fmt(d.total)); });
            $$('[data-live-mine]').forEach(function (el) { setText(el, fmt(d.mine)); });
            $$('[data-live-zone]').forEach(function (el) {
                var v = d.zones[el.dataset.liveZone];
                if (v !== undefined) setText(el, fmt(v));
            });
        });
    }

    /* ---------- 2. Daftar "Tiket saya" ---------- */
    var list = document.querySelector('[data-live-tickets]');
    if (list) {
        var known = $$('.ticket-item', list).map(function (li) { return li.dataset.code; });
        var first = true;
        var listTask = addTask(list.dataset.liveTickets, function (d) {
            // balasan pertama = isi yang sudah tampil, tidak perlu diganti
            if (first) { first = false; if ((d.codes || []).join('|') === known.join('|')) return; }
            // jangan ganggu kalau user sedang fokus di tombol/form dalam daftar (misal mau hapus)
            if (list.contains(document.activeElement)) { listTask.etag = null; return; }
            list.innerHTML = d.html;
            $$('.ticket-item', list).forEach(function (li) {
                if (known.indexOf(li.dataset.code) === -1) li.classList.add('is-new');
            });
            known = d.codes || [];
        });
    }

    /* ---------- 3. Satu tiket: halaman e-tiket dan halaman edit ---------- */
    var ticketEl = document.querySelector('[data-live-ticket]');
    if (ticketEl) {
        var isEdit = ticketEl.dataset.liveMode === 'edit';
        var loadedAt = ticketEl.dataset.updatedAt || null;

        addTask(ticketEl.dataset.liveTicket, function (d) {
            if (isEdit) {
                // halaman edit: jangan timpa isian form, cukup beri tahu
                if (loadedAt && d.updated_at && d.updated_at !== loadedAt) {
                    banner(ticketEl, 'Tiket ini baru saja diubah di perangkat lain.', false, {
                        label: 'Muat ulang data terbaru', run: function () { location.reload(); },
                    });
                    loadedAt = d.updated_at;
                }
                return;
            }
            $$('[data-field]', ticketEl).forEach(function (el) {
                var v = d[el.dataset.field];
                if (v !== undefined) setText(el, v);
            });
            var pending = ticketEl.querySelector('[data-email-pending]');
            if (pending && d.email_sent) {
                pending.classList.remove('notice-error');
                pending.removeAttribute('data-email-pending');
                pending.textContent = 'E-tiket sudah dikirim ke ' + d.email + '. Kalau belum masuk dalam beberapa menit, cek folder spam.';
                pop(pending);
            }
        }, function () {
            // 404: tiket sudah dihapus / dibatalkan di tempat lain
            banner(ticketEl, 'Tiket ini sudah dibatalkan di perangkat lain.', true, {
                label: 'Lihat tiket saya', run: function () { location.href = '/tiket-saya'; },
            });
            $$('button[type=submit], input, select', ticketEl).forEach(function (el) { el.disabled = true; });
            ticketEl.style.opacity = '.55';
        });
    }

    if (tasks.length) schedule(0);
})();
