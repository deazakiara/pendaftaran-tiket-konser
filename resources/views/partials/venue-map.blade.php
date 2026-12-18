{{--
    Denah amfiteater interaktif untuk memilih zona tiket.
    Klik / Enter pada zona = memilih radio "Kategori tiket" yang sama di form.
    Hanya tampilan: datanya tetap dari config/konser.php, pilihan tetap disimpan lewat radio biasa.
--}}
@php
    $cx = 200; $cy = 26; // titik tengah panggung (sumber "kipas" amfiteater)

    // titik pada lingkaran; sudut 0 = lurus ke bawah, negatif = kiri
    $pt = fn ($r, $deg) => [round($cx + $r * sin(deg2rad($deg)), 2), round($cy + $r * cos(deg2rad($deg)), 2)];

    // bentuk "irisan cincin" (annular sector) dari sudut a1 ke a2
    $sector = function ($r1, $r2, $a1, $a2) use ($pt) {
        [$x1, $y1] = $pt($r2, $a1); [$x2, $y2] = $pt($r2, $a2);
        [$x3, $y3] = $pt($r1, $a2); [$x4, $y4] = $pt($r1, $a1);
        $large = abs($a2 - $a1) > 180 ? 1 : 0;
        return "M$x1 $y1 A$r2 $r2 0 $large 0 $x2 $y2 L$x3 $y3 A$r1 $r1 0 $large 1 $x4 $y4 Z";
    };

    // titik-titik kursi di sepanjang beberapa baris
    $seats = function ($r1, $r2, $a1, $a2, $rows = 5, $gap = 10) use ($pt) {
        $out = [];
        for ($i = 0; $i < $rows; $i++) {
            $r = $r1 + 7 + $i * (($r2 - $r1 - 14) / max(1, $rows - 1));
            $step = rad2deg($gap / $r);
            for ($a = $a1 + $step / 2; $a < $a2 - $step / 3; $a += $step) {
                $out[] = $pt($r, $a);
            }
        }
        return $out;
    };

    // geometri tiap zona (kunci harus sama dengan config konser.tickets)
    $zones = [
        'festival' => ['path' => [$sector(52, 122, -56, 56)], 'seats' => [], 'label' => $pt(88, 0), 'color' => '#FF7A33'],
        'tribune' => [
            'path' => [$sector(134, 210, -78, -21), $sector(134, 210, 21, 78)],
            'seats' => array_merge($seats(134, 210, -78, -21), $seats(134, 210, 21, 78)),
            'label' => null, 'labels' => [$pt(172, -50), $pt(172, 50)], 'color' => '#FF5CA8',
        ],
        'vip' => ['path' => [$sector(134, 210, -18, 18)], 'seats' => $seats(134, 210, -18, 18, 4, 12), 'label' => $pt(172, 0), 'color' => '#FFC067'],
    ];

    // penonton berdiri di area festival (titik acak tapi selalu sama)
    mt_srand(12);
    $crowd = [];
    for ($i = 0; $i < 70; $i++) {
        $crowd[] = $pt(mt_rand(60, 116), mt_rand(-50, 50));
    }
    mt_srand();
@endphp

<div class="venue" data-venue>
    <div class="venue-head">
        <span class="venue-title">Denah venue</span>
        <span class="venue-hint">Klik zona untuk memilih</span>
    </div>

    <div class="venue-stage-wrap">
        <svg class="venue-map" viewBox="0 0 400 248" role="group" aria-label="Denah {{ config('konser.venue') }}">
            <defs>
                <radialGradient id="venue-glow" cx="50%" cy="0%" r="70%">
                    <stop offset="0%" stop-color="#FFB27A" stop-opacity=".45"/>
                    <stop offset="100%" stop-color="#FFB27A" stop-opacity="0"/>
                </radialGradient>
            </defs>

            {{-- cahaya panggung --}}
            <path d="M{{ $cx - 70 }} 30 L{{ $cx - 190 }} 248 L{{ $cx + 190 }} 248 L{{ $cx + 70 }} 30 Z" fill="url(#venue-glow)" class="venue-light"/>

            @foreach ($zones as $key => $zone)
                @isset($tickets[$key])
                    <g class="venue-zone" data-zone="{{ $key }}" style="--zc: {{ $zone['color'] }}"
                       tabindex="0" role="button" aria-pressed="false"
                       aria-label="Zona {{ $tickets[$key]['label'] }}, Rp {{ number_format($tickets[$key]['price'], 0, ',', '.') }}">
                        @foreach ($zone['path'] as $d)
                            <path class="venue-shape" d="{{ $d }}"/>
                        @endforeach
                        @foreach ($zone['seats'] as [$sx, $sy])
                            <circle class="venue-seat" cx="{{ $sx }}" cy="{{ $sy }}" r="2.6"/>
                        @endforeach
                        @if ($key === 'festival')
                            @foreach ($crowd as [$sx, $sy])
                                <circle class="venue-person" cx="{{ $sx }}" cy="{{ $sy }}" r="1.8"/>
                            @endforeach
                        @endif
                        @foreach ($zone['labels'] ?? [$zone['label']] as [$lx, $ly])
                            <text class="venue-label" x="{{ $lx }}" y="{{ $ly + 4 }}">{{ $tickets[$key]['label'] }}</text>
                        @endforeach
                    </g>
                @endisset
            @endforeach

            {{-- panggung --}}
            <g class="venue-stage" aria-hidden="true">
                <rect x="{{ $cx - 72 }}" y="4" width="144" height="30" rx="8"/>
                <text x="{{ $cx }}" y="24">PANGGUNG</text>
            </g>
        </svg>
        <div class="venue-tip" role="status" aria-live="polite" hidden></div>
    </div>

    <ul class="venue-legend">
        @foreach ($tickets as $key => $ticket)
            <li data-zone="{{ $key }}" style="--zc: {{ $zones[$key]['color'] ?? '#999' }}">
                <span class="venue-dot" aria-hidden="true"></span>
                <span class="venue-legend-name">{{ $ticket['label'] }}</span>
                <span class="venue-legend-live"><span data-live-zone="{{ $key }}">…</span> terpesan</span>
            </li>
        @endforeach
    </ul>
</div>

@once
    @push('scripts')
    <script>
        // Denah venue: klik zona -> pilih radio kategori di form yang sama (dan sebaliknya)
        document.querySelectorAll('[data-venue]').forEach(function (venue) {
            var form = venue.closest('form');
            if (!form) return;
            var zones = venue.querySelectorAll('.venue-zone');
            var tip = venue.querySelector('.venue-tip');
            var wrap = venue.querySelector('.venue-stage-wrap');

            function radioFor(key) { return form.querySelector('input[name="ticket_type"][value="' + key + '"]'); }

            function sync() {
                var picked = form.querySelector('input[name="ticket_type"]:checked');
                var key = picked ? picked.value : null;
                zones.forEach(function (z) {
                    var on = z.dataset.zone === key;
                    z.classList.toggle('is-selected', on);
                    z.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                venue.classList.toggle('has-selection', !!key);
                venue.querySelectorAll('.venue-legend li').forEach(function (li) {
                    li.classList.toggle('is-selected', li.dataset.zone === key);
                });
            }

            function pick(key) {
                var radio = radioFor(key);
                if (!radio) return;
                radio.checked = true;
                radio.dispatchEvent(new Event('change', { bubbles: true }));
                if (window.anime && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    var z = venue.querySelector('.venue-zone[data-zone="' + key + '"]');
                    window.anime.animate(z, { scale: [1.04, 1], ease: window.anime.spring({ bounce: .5, duration: 500 }) });
                }
            }

            function showTip(z, e) {
                var radio = radioFor(z.dataset.zone);
                if (!radio || !tip) return;
                var li = venue.querySelector('.venue-legend li[data-zone="' + z.dataset.zone + '"] [data-live-zone]');
                var label = radio.closest('.option');
                var name = label ? label.querySelector('.option-name').textContent : z.dataset.zone;
                var price = label ? label.querySelector('.option-price').textContent : '';
                var note = label ? label.querySelector('.option-note').textContent : '';
                tip.innerHTML = '<strong></strong><span class="venue-tip-price"></span><span class="venue-tip-note"></span><span class="venue-tip-live"></span>';
                tip.children[0].textContent = name;
                tip.children[1].textContent = price;
                tip.children[2].textContent = note;
                tip.children[3].textContent = (li ? li.textContent : '…') + ' tiket terpesan';
                tip.hidden = false;
                var r = wrap.getBoundingClientRect();
                var x, y;
                if (e && e.clientX) { x = e.clientX - r.left; y = e.clientY - r.top; }
                else { var b = z.getBoundingClientRect(); x = b.left - r.left + b.width / 2; y = b.top - r.top + b.height / 2; }
                tip.style.left = Math.min(Math.max(x, 80), r.width - 80) + 'px';
                tip.style.top = Math.max(y - 12, 10) + 'px';
            }
            function hideTip() { if (tip) tip.hidden = true; }

            zones.forEach(function (z) {
                z.addEventListener('click', function () { pick(z.dataset.zone); });
                z.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pick(z.dataset.zone); }
                });
                z.addEventListener('pointermove', function (e) { if (e.pointerType === 'mouse') showTip(z, e); });
                z.addEventListener('pointerleave', hideTip);
                z.addEventListener('focus', function () { showTip(z, null); });
                z.addEventListener('blur', hideTip);
            });
            venue.querySelectorAll('.venue-legend li').forEach(function (li) {
                li.addEventListener('click', function () { pick(li.dataset.zone); });
            });

            form.addEventListener('change', function (e) {
                if (e.target && e.target.name === 'ticket_type') sync();
            });
            sync();
        });
    </script>
    @endpush
@endonce
