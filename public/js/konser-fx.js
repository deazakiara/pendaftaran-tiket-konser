/*
 * Efek interaktif Gema Senja Fest (tampilan saja, tidak mengubah data/form).
 * Butuh anime.js v4 (public/vendor/anime/anime.umd.min.js), dimuat sebelum file ini.
 *
 * Isi:
 *  1. Kerumunan penonton (SVG) yang bergoyang
 *  2. Intro: judul muncul per huruf, tiket turun
 *  3. Lampu sorot panggung bergoyang + ikut cursor
 *  4. Cahaya & lingkaran yang mengikuti cursor
 *  5. Partikel cahaya (canvas) yang menghindari cursor
 *  6. Efek scroll: progress bar, parallax matahari, marquee, konten muncul
 *  7. Tiket & kartu zona miring 3D, tombol magnetis
 *  8. Kartu zona mengisi pilihan tiket di form
 */
(function () {
    'use strict';

    var root = document.documentElement;
    var A = window.anime;
    if (!A) { root.classList.remove('js'); return; }
    window.__konserFx = true;

    var animate = A.animate, createTimeline = A.createTimeline, createAnimatable = A.createAnimatable,
        stagger = A.stagger, splitText = A.splitText, onScroll = A.onScroll, utils = A.utils, spring = A.spring;

    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    function $(s, c) { return (c || document).querySelector(s); }
    function $$(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }
    function rand(a, b) { return a + Math.random() * (b - a); }
    function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }

    // Angka acak yang selalu sama setiap dimuat (supaya kerumunan tidak "loncat")
    var seed = 7;
    function seeded() { seed = (seed * 16807) % 2147483647; return (seed - 1) / 2147483646; }

    if (!reduce) root.style.scrollBehavior = 'smooth';

    /* ---------- 1. Kerumunan penonton ---------- */
    function buildCrowd() {
        var host = $('.crowd');
        if (!host) return;
        var W = 1400, H = 220, out = [];

        function person(cx, cy, r, rowClass, armSide, phone) {
            var g = '<g class="fan ' + rowClass + '">';
            // badan + kepala
            g += '<rect x="' + (cx - r * 1.35) + '" y="' + (cy + r * .75) + '" width="' + (r * 2.7) + '" height="' + (H - cy) + '" rx="' + (r * 1.1) + '"/>';
            g += '<circle cx="' + cx + '" cy="' + cy + '" r="' + r + '"/>';
            // tangan diangkat
            if (armSide) {
                var sx = cx + armSide * r * 1.05, sy = cy + r * 1.3;
                var hx = sx + armSide * r * rand(.2, .9), hy = cy - r * rand(2.4, 3.4);
                g += '<g class="arm" style="transform-origin:' + sx + 'px ' + sy + 'px">';
                g += '<line x1="' + sx + '" y1="' + sy + '" x2="' + hx + '" y2="' + hy + '" stroke-width="' + (r * .55) + '" stroke-linecap="round" class="limb"/>';
                g += '<circle cx="' + hx + '" cy="' + hy + '" r="' + (r * .38) + '"/>';
                if (phone) g += '<rect class="phone" x="' + (hx - r * .3) + '" y="' + (hy - r * 1.15) + '" width="' + (r * .6) + '" height="' + (r * .95) + '" rx="2"/>';
                g += '</g>';
            }
            return g + '</g>';
        }

        for (var x = -10; x < W + 30; x += 30 + seeded() * 14) {
            var arm = seeded() < .35 ? (seeded() < .5 ? -1 : 1) : 0;
            out.push(person(x, 122 + seeded() * 14, 11 + seeded() * 3, 'row-back', arm, arm && seeded() < .35));
        }
        for (var x2 = 0; x2 < W + 40; x2 += 44 + seeded() * 18) {
            var arm2 = seeded() < .3 ? (seeded() < .5 ? -1 : 1) : 0;
            out.push(person(x2, 158 + seeded() * 12, 17 + seeded() * 4, 'row-front', arm2, arm2 && seeded() < .3));
        }

        host.innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '" preserveAspectRatio="xMidYMax slice" focusable="false">' +
            '<style>.row-back .limb{stroke:#241B45}.row-front .limb{stroke:#15122A}</style>' + out.join('') + '</svg>';

        if (reduce) return;
        // penonton bergoyang mengikuti "beat"
        $$('.fan', host).forEach(function (fan) {
            animate(fan, {
                y: [0, -rand(3, 8)],
                duration: rand(360, 520),
                delay: rand(0, 600),
                ease: 'inOut(2)',
                alternate: true,
                loop: true,
            });
        });
        $$('.arm', host).forEach(function (arm) {
            animate(arm, {
                rotate: [rand(-14, -4), rand(4, 14)],
                duration: rand(700, 1100),
                ease: 'inOut(2)',
                alternate: true,
                loop: true,
            });
        });
        // cahaya layar HP berkedip
        animate($$('.phone', host), {
            opacity: [1, .55],
            duration: 900,
            delay: stagger(140),
            alternate: true,
            loop: true,
        });
    }

    /* ---------- 2. Intro ---------- */
    function intro() {
        var title = $('.event-name');
        var chars = [];
        if (title && splitText) {
            chars = splitText(title, { words: true, chars: { class: 'char' } }).chars || [];
        }
        utils.set('.poster > *', { opacity: 1 });

        if (reduce) {
            utils.set('.ticket-wrap', { opacity: 1 });
            return;
        }

        utils.set('.kicker, .tagline, .event-info, .scroll-hint', { opacity: 0 });
        if (chars.length) utils.set(chars, { opacity: 0, y: '0.55em', rotate: () => rand(-12, 12) });

        createTimeline({ defaults: { ease: 'out(4)', duration: 900 } })
            .add('.kicker', { opacity: [0, 1], y: [14, 0], duration: 600 })
            .add(chars, { opacity: 1, y: '0em', rotate: 0, delay: stagger(34), duration: 1000, ease: 'out(4)' }, '-=300')
            .add('.ticket-wrap', { opacity: [0, 1], y: [60, 0], rotate: [3, 0], duration: 1200 }, '-=1100')
            .add('.tagline, .event-info, .scroll-hint', { opacity: [0, 1], y: [18, 0], delay: stagger(110) }, '-=900');

        // huruf judul melompat saat disentuh cursor
        chars.forEach(function (ch) {
            ch.addEventListener('pointerenter', function () {
                animate(ch, {
                    y: [{ to: '-0.18em', duration: 180, ease: 'out(3)' }, { to: '0em', ease: spring({ bounce: .55, duration: 600 }) }],
                    rotate: [{ to: rand(-14, 14), duration: 180 }, { to: 0, duration: 600 }],
                    color: [{ to: '#FF8A3D', duration: 150 }, { to: '#FBF9FF', duration: 900 }],
                    composition: 'replace',
                });
            });
        });

        var flash = $('.flash');
        if (flash) animate(flash, { opacity: [0, 1], y: [-12, 0], scale: [.96, 1], delay: 900, duration: 700 });
    }

    /* ---------- 3. Lampu sorot ---------- */
    function beams() {
        var wrap = $('.beams');
        if (!wrap || reduce) return;
        $$('.beam', wrap).forEach(function (beam, i) {
            animate(beam, {
                rotate: [i % 2 ? 9 : -9, i % 2 ? -9 : 9],
                duration: rand(3200, 5200),
                ease: 'inOut(2)',
                alternate: true,
                loop: true,
            });
            animate(beam, {
                opacity: [.28, .7],
                duration: rand(900, 1800),
                delay: rand(0, 800),
                ease: 'inOut(3)',
                alternate: true,
                loop: true,
            });
        });
        if (finePointer) {
            var follow = createAnimatable(wrap, { x: 1400, ease: 'out(3)' });
            window.addEventListener('pointermove', function (e) {
                follow.x((e.clientX / window.innerWidth - .5) * 80);
            }, { passive: true });
        }
    }

    /* ---------- 4. Cahaya & lingkaran cursor ---------- */
    function cursor() {
        var spot = $('.spot');
        var ring = $('.cursor-ring');
        if (!finePointer || reduce) {
            if (spot) spot.style.opacity = '0';
            return;
        }
        var ringMove = createAnimatable(ring, { x: { duration: 380 }, y: { duration: 380 }, ease: 'out(3)' });
        var mx = 0, my = 0, queued = false;

        window.addEventListener('pointermove', function (e) {
            mx = e.clientX; my = e.clientY;
            ringMove.x(mx).y(my);
            ring.classList.add('is-on');
            if (!queued) {
                queued = true;
                requestAnimationFrame(function () {
                    spot.style.setProperty('--mx', mx + 'px');
                    spot.style.setProperty('--my', my + 'px');
                    queued = false;
                });
            }
        }, { passive: true });

        document.addEventListener('pointerover', function (e) {
            var t = e.target;
            ring.classList.toggle('is-text', !!t.closest('input:not([type=radio]):not([type=checkbox]), select, textarea'));
            ring.classList.toggle('is-hover', !!t.closest('a, button, label.option, .check, [data-tilt] , .event-name .char'));
        });
        document.documentElement.addEventListener('pointerleave', function () { ring.classList.remove('is-on'); });
        window.addEventListener('pointerdown', function () { animate(ring, { scale: [.7, 1], duration: 450, ease: 'out(3)' }); });
    }

    /* ---------- 5. Partikel cahaya ---------- */
    function sparks() {
        var canvas = $('#sparks');
        if (!canvas || reduce) { if (canvas) canvas.remove(); return; }
        var ctx = canvas.getContext('2d');
        var dpr = Math.min(window.devicePixelRatio || 1, 2);
        var W = 0, H = 0, parts = [], mouse = { x: -999, y: -999 }, running = true;
        var colors = ['255,190,130', '255,138,61', '255,120,180', '200,170,255', '255,230,180'];

        function resize() {
            W = window.innerWidth; H = window.innerHeight;
            canvas.width = W * dpr; canvas.height = H * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            var n = W < 700 ? 28 : 64;
            while (parts.length < n) parts.push(spawn(true));
            parts.length = n;
        }
        function spawn(anyY) {
            return {
                x: Math.random() * W,
                y: anyY ? Math.random() * H : H + 10,
                r: rand(.6, 2.2),
                vy: -rand(.15, .55),
                vx: rand(-.15, .15),
                tw: rand(0, Math.PI * 2),
                c: colors[(Math.random() * colors.length) | 0],
            };
        }
        function tick() {
            if (!running) return;
            ctx.clearRect(0, 0, W, H);
            ctx.globalCompositeOperation = 'lighter';
            for (var i = 0; i < parts.length; i++) {
                var p = parts[i];
                var dx = p.x - mouse.x, dy = p.y - mouse.y, d2 = dx * dx + dy * dy;
                if (d2 < 14400) { var f = (14400 - d2) / 14400 * .9; var d = Math.sqrt(d2) || 1; p.x += dx / d * f * 2; p.y += dy / d * f * 2; }
                p.x += p.vx + Math.sin(p.tw) * .2;
                p.y += p.vy;
                p.tw += .03;
                if (p.y < -10 || p.x < -20 || p.x > W + 20) parts[i] = spawn(false);
                var a = .45 + Math.sin(p.tw * 2) * .35;
                ctx.fillStyle = 'rgba(' + p.c + ',' + (a * .18) + ')';
                ctx.beginPath(); ctx.arc(p.x, p.y, p.r * 4, 0, 6.283); ctx.fill();
                ctx.fillStyle = 'rgba(' + p.c + ',' + a + ')';
                ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, 6.283); ctx.fill();
            }
            requestAnimationFrame(tick);
        }
        window.addEventListener('resize', resize);
        window.addEventListener('pointermove', function (e) { mouse.x = e.clientX; mouse.y = e.clientY; }, { passive: true });
        document.addEventListener('visibilitychange', function () {
            running = !document.hidden;
            if (running) requestAnimationFrame(tick);
        });
        resize();
        requestAnimationFrame(tick);
    }

    /* ---------- 6. Efek scroll ---------- */
    function scrollFx() {
        var bar = $('.scroll-progress');
        var sun = $('.sun');
        var crowd = $('.crowd');
        var tracks = $$('.marquee-track').map(function (t) {
            return { el: t, x: 0, speed: parseFloat(t.dataset.speed || '1'), half: t.scrollWidth / 2 };
        });
        var lastY = window.scrollY, velocity = 0, ticking = false;

        function onScrollTick() {
            var y = window.scrollY;
            var max = document.documentElement.scrollHeight - window.innerHeight;
            if (bar) bar.style.setProperty('--progress', max > 0 ? (y / max).toFixed(4) : 0);
            if (!reduce) {
                if (sun) sun.style.setProperty('--sun-shift', (y * .35).toFixed(1) + 'px');
                if (crowd) crowd.style.transform = 'translateY(' + (y * -.06).toFixed(1) + 'px)';
            }
            ticking = false;
        }
        window.addEventListener('scroll', function () {
            velocity += window.scrollY - lastY;
            lastY = window.scrollY;
            if (!ticking) { ticking = true; requestAnimationFrame(onScrollTick); }
        }, { passive: true });
        window.addEventListener('resize', function () { tracks.forEach(function (t) { t.half = t.el.scrollWidth / 2; }); });
        onScrollTick();

        // marquee: lebih cepat & miring saat di-scroll
        if (tracks.length && !reduce) {
            var boost = 0;
            (function loop() {
                boost += (clamp(velocity * .25, -18, 18) - boost) * .12;
                velocity *= .8;
                tracks.forEach(function (t) {
                    t.x -= t.speed * (1.1 + Math.abs(boost)) * (boost < -0.5 ? -1 : 1);
                    if (t.x <= -t.half) t.x += t.half;
                    if (t.x > 0) t.x -= t.half;
                    t.el.style.transform = 'translate3d(' + t.x.toFixed(2) + 'px,0,0) skewX(' + (-boost * .6).toFixed(2) + 'deg)';
                });
                requestAnimationFrame(loop);
            })();
        }

        // konten muncul satu per satu saat masuk layar
        $$('[data-reveal]').forEach(function (el) {
            if (reduce) { el.style.opacity = '1'; return; }
            var siblings = $$(':scope > [data-reveal]', el.parentElement);
            var idx = Math.max(0, siblings.indexOf(el));
            animate(el, {
                opacity: [0, 1],
                y: [56, 0],
                duration: 1000,
                delay: idx * 90,
                ease: 'out(4)',
                autoplay: onScroll({ target: el, enter: 'bottom-=6% top', repeat: false }),
            });
        });
    }

    /* ---------- 7. Miring 3D & tombol magnetis ---------- */
    function tilt(el, max, glare) {
        var t = createAnimatable(el, { rotateX: 600, rotateY: 600, ease: 'out(3)' });
        function reset() { t.rotateX(0).rotateY(0); }
        el.addEventListener('pointermove', function (e) {
            var r = el.getBoundingClientRect();
            var px = (e.clientX - r.left) / r.width, py = (e.clientY - r.top) / r.height;
            el.style.setProperty('--x', (px * 100).toFixed(1) + '%');
            el.style.setProperty('--y', (py * 100).toFixed(1) + '%');
            if (glare) {
                glare.style.setProperty('--gx', (px * 100).toFixed(1) + '%');
                glare.style.setProperty('--gy', (py * 100).toFixed(1) + '%');
            }
            if (el.matches(':focus-within')) { reset(); return; } // jangan goyang saat sedang mengetik
            t.rotateY((px - .5) * max * 2).rotateX((.5 - py) * max * 2);
        });
        el.addEventListener('pointerleave', reset);
        el.addEventListener('focusin', reset);
    }

    function interactive() {
        if (reduce) return;
        if (finePointer) {
            var ticket = $('.ticket-wrap .ticket');
            if (ticket) {
                var glare = document.createElement('span');
                glare.className = 'ticket-glare';
                glare.setAttribute('aria-hidden', 'true');
                ticket.appendChild(glare);
                tilt(ticket, 4, glare);
            }
            $$('[data-tilt]').forEach(function (el) { tilt(el, 9, null); });

            $$('.btn:not(.btn-small), .zone-pick, [data-magnetic]').forEach(function (btn) {
                var m = createAnimatable(btn, { x: 500, y: 500, ease: 'out(3)' });
                var strength = btn.closest('.ticket') ? .08 : .3;
                btn.addEventListener('pointermove', function (e) {
                    var r = btn.getBoundingClientRect();
                    m.x((e.clientX - r.left - r.width / 2) * strength).y((e.clientY - r.top - r.height / 2) * strength);
                });
                btn.addEventListener('pointerleave', function () { m.x(0).y(0); });
            });
        } else {
            // layar sentuh: cahaya kartu tetap ikut jari
            $$('[data-tilt]').forEach(function (el) {
                el.addEventListener('pointermove', function (e) {
                    var r = el.getBoundingClientRect();
                    el.style.setProperty('--x', ((e.clientX - r.left) / r.width * 100) + '%');
                    el.style.setProperty('--y', ((e.clientY - r.top) / r.height * 100) + '%');
                });
            });
        }

        // tombol terasa "ditekan"
        $$('.btn, .zone-pick').forEach(function (btn) {
            btn.addEventListener('pointerdown', function () { animate(btn, { scale: .95, duration: 120, ease: 'out(2)' }); });
            ['pointerup', 'pointerleave'].forEach(function (ev) {
                btn.addEventListener(ev, function () { animate(btn, { scale: 1, ease: spring({ bounce: .55, duration: 450 }) }); });
            });
        });

        // equalizer di label "Live"
        $$('.eq i').forEach(function (bar, i) {
            animate(bar, {
                scaleY: [.25, 1, .45, .85, .3],
                duration: rand(800, 1300),
                delay: i * 90,
                ease: 'inOut(2)',
                loop: true,
            });
        });

        // total harga "memantul" saat berubah
        var total = $('#total');
        if (total && window.MutationObserver) {
            total.style.display = 'inline-block';
            new MutationObserver(function () {
                animate(total, { scale: [1.18, 1], ease: spring({ bounce: .5, duration: 550 }) });
            }).observe(total, { childList: true, characterData: true, subtree: true });
        }
    }

    /* ---------- 8. Kartu zona memilih tiket di form ---------- */
    function zonePicker() {
        var form = $('#ticket-form');
        if (!form) return;
        $$('[data-pick-ticket]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var radio = form.querySelector('input[name="ticket_type"][value="' + btn.dataset.pickTicket + '"]');
                if (!radio) return;
                radio.checked = true;
                radio.dispatchEvent(new Event('change', { bubbles: true }));
                form.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
                radio.focus({ preventScroll: true });
                if (reduce) return;
                var option = radio.closest('.option');
                setTimeout(function () {
                    animate(form, { rotate: [0, -1.5, 1.2, 0], duration: 700, ease: 'inOut(2)' });
                    if (option) animate(option, {
                        backgroundColor: ['#FFD3B8', '#F3EEFB'],
                        duration: 1400,
                        ease: 'out(3)',
                        onComplete: function () { option.style.backgroundColor = ''; },
                    });
                }, 550);
            });
        });
    }

    function safe(fn) { try { fn(); } catch (err) { if (window.console) console.warn('[konser-fx]', err); } }

    safe(buildCrowd);
    safe(intro);
    safe(beams);
    safe(cursor);
    safe(sparks);
    safe(scrollFx);
    safe(interactive);
    safe(zonePicker);

    // jaga-jaga: pastikan konten tidak pernah tersembunyi kalau ada efek yang gagal
    setTimeout(function () {
        $$('.poster > *, .ticket-wrap').forEach(function (el) {
            if (getComputedStyle(el).opacity === '0') el.style.opacity = '1';
        });
    }, 4000);
})();
