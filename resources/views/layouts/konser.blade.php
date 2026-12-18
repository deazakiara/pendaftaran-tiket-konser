<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('konser.name'))</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@700;900&family=Onest:wght@400;500;600&display=swap" rel="stylesheet">

    {{-- Efek animasi (anime.js + konser-fx.js). Kalau JS gagal dimuat, semua konten tetap tampil. --}}
    <script>
        document.documentElement.classList.add('js');
        setTimeout(function () { if (!window.__konserFx) document.documentElement.classList.remove('js'); }, 2500);
    </script>
    <script src="https://cdn.jsdelivr.net/npm/animejs@4.5.0/dist/bundles/anime.umd.min.js" defer></script>
    <script src="{{ asset('js/konser-fx.js') }}?v={{ @filemtime(public_path('js/konser-fx.js')) }}" defer></script>
    @auth
        {{-- Data realtime: cek perubahan ke server tiap ±3 detik --}}
        <script src="{{ asset('js/konser-live.js') }}?v={{ @filemtime(public_path('js/konser-live.js')) }}" defer></script>
    @endauth

    <style>
        /* ---------- Warna & font (ganti di sini kalau mau ubah tema) ---------- */
        :root {
            --night: #191C3D;
            --ember: #FF7A33;
            --ember-hover: #FF8F52;
            --paper: #FBF9FF;
            --ink: #1C1A2E;
            --muted: #625C78;
            --line: #DCD5EA;
            --tint: #F3EEFB;
            --error: #B4233F;
            --ground: #15122A;
            --display: 'Big Shoulders Display', Impact, 'Arial Narrow', sans-serif;
            --body: 'Onest', system-ui, -apple-system, 'Segoe UI', sans-serif;
        }

        * { box-sizing: border-box; }
        html, body { margin: 0; }

        body {
            min-height: 100vh;
            font-family: var(--body);
            font-size: 16px;
            line-height: 1.5;
            color: var(--paper);
            background-color: #0E0C22;
            overflow-x: hidden;
        }
        ::selection { background: var(--ember); color: var(--ink); }

        /* ---------- Tata letak: poster kiri, tiket kanan ---------- */
        .page {
            --ground-h: 18vh;
            position: relative;
            overflow: hidden;
            min-height: 100vh;
            /* langit senja */
            background-image: linear-gradient(180deg, #0E0C22 0%, #191C3D 18%, #2B2453 40%, #5E3160 64%, #C8503F 86%, #FF8A3D 100%);
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 460px);
            gap: clamp(32px, 6vw, 96px);
            padding: clamp(32px, 6vw, 88px) clamp(20px, 6vw, 96px);
        }

        /* matahari terbenam + tanah */
        .sun {
            position: absolute;
            z-index: 0;
            left: clamp(20px, 8vw, 140px);
            bottom: var(--ground-h);
            width: min(30vw, 380px);
            aspect-ratio: 1;
            border-radius: 50%;
            background: radial-gradient(circle at 50% 38%, #FFE7B0 0%, #FFC067 40%, #FF7A33 80%);
            box-shadow: 0 0 120px 30px rgba(255, 138, 61, .35);
            translate: 0 calc(var(--sun-shift, 0px));
            transform: translateY(58%);
            animation: sunset 2.8s cubic-bezier(.2, .7, .2, 1) both;
        }
        @keyframes sunset {
            from { transform: translateY(28%); }
            to   { transform: translateY(58%); }
        }
        .ground {
            position: absolute;
            z-index: 1;
            left: 0; right: 0; bottom: 0;
            height: var(--ground-h);
            background: var(--ground);
            box-shadow: 0 -1px 0 rgba(255, 170, 110, .35);
        }

        /* ---------- Poster acara ---------- */
        .poster {
            position: relative;
            z-index: 2;
            align-self: start;
            max-width: 640px;
            text-shadow: 0 1px 14px rgba(25, 28, 61, .45);
        }
        .event-name {
            margin: 0;
            font-family: var(--display);
            font-weight: 900;
            font-size: clamp(3.75rem, 9vw, 8.75rem);
            line-height: .86;
            text-wrap: balance;
        }
        .tagline {
            margin: 20px 0 0;
            max-width: 34ch;
            font-size: 1.125rem;
            line-height: 1.55;
            color: #E6DAF3;
        }
        .event-info {
            display: flex;
            flex-wrap: wrap;
            gap: 16px 40px;
            margin: 32px 0 0;
        }
        .event-info dt { font-size: .875rem; color: #C3B4DB; }
        .event-info dd { margin: 2px 0 0; font-size: 1.0625rem; font-weight: 500; }

        /* ---------- Tiket (form) ---------- */
        .ticket-wrap {
            position: relative;
            z-index: 3;
            align-self: center;
            width: 100%;
        }
        .ticket {
            --notch: 14px;
            display: block;
            margin: 0;
        }
        /* bayangan tiket (box-shadow di belakang, lebih ringan daripada filter drop-shadow) */
        .ticket::before {
            content: "";
            position: absolute;
            z-index: -1;
            inset: 24px 18px 0;
            border-radius: 22px;
            box-shadow: 0 28px 60px rgba(12, 8, 32, .55);
            pointer-events: none;
        }
        .ticket-main,
        .ticket-stub {
            background: var(--paper);
            color: var(--ink);
        }
        /* lubang setengah lingkaran di batas sobekan tiket */
        .ticket-main {
            padding: 32px 32px 28px;
            border-radius: 22px 22px 0 0;
            -webkit-mask:
                radial-gradient(circle var(--notch) at 0 100%, #0000 98%, #000) left / 51% 100% no-repeat,
                radial-gradient(circle var(--notch) at 100% 100%, #0000 98%, #000) right / 51% 100% no-repeat;
                    mask:
                radial-gradient(circle var(--notch) at 0 100%, #0000 98%, #000) left / 51% 100% no-repeat,
                radial-gradient(circle var(--notch) at 100% 100%, #0000 98%, #000) right / 51% 100% no-repeat;
        }
        .ticket-stub {
            position: relative;
            padding: 24px 32px 30px;
            border-radius: 0 0 22px 22px;
            -webkit-mask:
                radial-gradient(circle var(--notch) at 0 0, #0000 98%, #000) left / 51% 100% no-repeat,
                radial-gradient(circle var(--notch) at 100% 0, #0000 98%, #000) right / 51% 100% no-repeat;
                    mask:
                radial-gradient(circle var(--notch) at 0 0, #0000 98%, #000) left / 51% 100% no-repeat,
                radial-gradient(circle var(--notch) at 100% 0, #0000 98%, #000) right / 51% 100% no-repeat;
        }
        /* garis putus-putus sobekan */
        .ticket-stub::before {
            content: "";
            position: absolute;
            top: -1px;
            left: calc(var(--notch) + 8px);
            right: calc(var(--notch) + 8px);
            border-top: 2px dashed var(--line);
        }

        .ticket h2 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 600;
            line-height: 1.25;
        }
        .lead {
            margin: 8px 0 0;
            color: var(--muted);
            max-width: 40ch;
        }

        /* ---------- Isian form ---------- */
        .field { margin-top: 20px; }
        .field > label,
        .field > legend {
            display: block;
            margin-bottom: 6px;
            padding: 0;
            font-size: .9375rem;
            font-weight: 600;
        }
        fieldset.field { border: 0; padding: 0; min-width: 0; margin-left: 0; margin-right: 0; }

        input[type="text"],
        input[type="email"],
        input[type="tel"],
        input[type="password"],
        select {
            width: 100%;
            padding: 12px 14px;
            font: inherit;
            color: var(--ink);
            background: #fff;
            border: 1.5px solid var(--line);
            border-radius: 12px;
        }
        input:focus-visible,
        select:focus-visible {
            outline: 3px solid rgba(255, 122, 51, .45);
            outline-offset: 1px;
            border-color: #E8601A;
        }
        [aria-invalid="true"] { border-color: var(--error); }

        .hint  { margin: 6px 0 0; font-size: .875rem; color: var(--muted); }
        .error { margin: 6px 0 0; font-size: .875rem; color: var(--error); font-weight: 500; }

        /* pilihan kategori tiket */
        .option-list {
            border: 1.5px solid var(--line);
            border-radius: 14px;
            overflow: hidden;
            background: #fff;
        }
        .option {
            display: grid;
            grid-template-columns: auto 1fr auto;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            cursor: pointer;
            border-top: 1px solid var(--line);
        }
        .option:first-child { border-top: 0; }
        .option:has(input:checked) { background: var(--tint); }
        .option input {
            width: 18px;
            height: 18px;
            margin: 0;
            accent-color: #E8601A;
        }
        .option-name { display: block; font-weight: 600; }
        .option-note { display: block; font-size: .875rem; color: var(--muted); }
        .option-price { font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap; }

        /* ---------- Bagian bawah tiket ---------- */
        .total {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 16px;
            margin-bottom: 16px;
        }
        .total span { color: var(--muted); }
        .total output {
            font-family: var(--display);
            font-weight: 700;
            font-size: 2.25rem;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }

        .btn {
            display: block;
            width: 100%;
            padding: 15px 20px;
            font: inherit;
            font-size: 1.0625rem;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            color: var(--ink);
            background: var(--ember);
            border: 0;
            border-radius: 14px;
            cursor: pointer;
        }
        .btn:hover { background: var(--ember-hover); }
        .btn:focus-visible { outline: 3px solid var(--night); outline-offset: 3px; }
        .btn[disabled] { opacity: .7; cursor: progress; }
        .btn-quiet {
            background: transparent;
            border: 1.5px solid var(--line);
        }
        .btn-quiet:hover { background: var(--tint); }

        /* ---------- Halaman bukti registrasi ---------- */
        .code {
            margin: 24px 0 4px;
            font-family: var(--display);
            font-weight: 900;
            font-size: clamp(2.75rem, 9vw, 3.75rem);
            line-height: 1;
            letter-spacing: .04em;
            color: var(--night);
        }
        .code-note { margin: 0; font-size: .875rem; color: var(--muted); }
        .details {
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 10px 24px;
            margin: 24px 0 0;
        }
        .details dt { color: var(--muted); }
        .details dd { margin: 0; font-weight: 500; text-align: right; overflow-wrap: anywhere; }
        .notice { margin: 0 0 16px; line-height: 1.55; }
        .notice-error { color: var(--error); }

        /* ---------- Akun (login / sign up / tiket saya) ---------- */
        .account-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-end;
            gap: 8px 16px;
            margin-bottom: 14px;
            font-size: .9375rem;
        }
        .account-bar > span { color: rgba(251, 249, 255, .8); margin-right: auto; }
        .account-bar a,
        .account-bar button {
            padding: 0;
            font: inherit;
            font-weight: 600;
            color: var(--paper);
            background: none;
            border: 0;
            text-decoration: underline;
            text-underline-offset: 3px;
            cursor: pointer;
        }
        .account-bar a:hover,
        .account-bar button:hover { color: var(--ember-hover); }
        .account-bar form { margin: 0; }

        .flash {
            margin: 0 0 14px;
            padding: 12px 16px;
            color: var(--ink);
            background: #E8F6EC;
            border-radius: 12px;
            font-weight: 500;
        }

        .check {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 16px;
            font-size: .9375rem;
        }
        .check input { width: 18px; height: 18px; margin: 0; accent-color: #E8601A; }

        .switch-link { margin: 14px 0 0; text-align: center; color: var(--muted); }
        .switch-link a { color: var(--ink); font-weight: 600; }

        /* daftar tiket di halaman "Tiket saya" */
        .ticket-list { list-style: none; margin: 20px 0 0; padding: 0; }
        .ticket-item {
            padding: 16px 0;
            border-top: 1px solid var(--line);
        }
        .ticket-item:first-child { border-top: 0; padding-top: 0; }
        .ticket-item-head {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 12px;
        }
        .ticket-item-code {
            font-family: var(--display);
            font-weight: 900;
            font-size: 1.625rem;
            letter-spacing: .04em;
            color: var(--night);
            text-decoration: none;
        }
        .ticket-item-code:hover { color: #E8601A; }
        .ticket-item-meta { margin: 2px 0 0; color: var(--muted); font-size: .9375rem; }
        .ticket-actions { display: flex; gap: 8px; margin-top: 10px; }
        .ticket-actions form { margin: 0; }
        .btn-small {
            display: inline-block;
            width: auto;
            padding: 8px 14px;
            font-size: .875rem;
            border-radius: 10px;
        }
        .btn-danger {
            color: var(--error);
            background: transparent;
            border: 1.5px solid #F0C4CD;
        }
        .btn-danger:hover { background: #FBEBEE; }
        .empty { margin: 20px 0 0; color: var(--muted); }
        .btn + .btn { margin-top: 10px; }
        .ticket-stub form { margin: 10px 0 0; }

        /* indikator kekuatan password: 3 balok, warnanya ikut level */
        .strength { margin-top: 8px; }
        .strength-bar { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
        .strength-bar span { height: 6px; border-radius: 3px; background: var(--line); transition: background .2s; }
        .strength-label { margin: 6px 0 0; font-size: .875rem; font-weight: 600; min-height: 1.3em; }
        .strength[data-level="1"] .strength-bar span:nth-child(-n+1) { background: var(--error); }
        .strength[data-level="2"] .strength-bar span:nth-child(-n+2) { background: #E89B1A; }
        .strength[data-level="3"] .strength-bar span:nth-child(-n+3) { background: #2E9E5B; }
        .strength[data-level="1"] .strength-label { color: var(--error); }
        .strength[data-level="2"] .strength-label { color: #9A6200; }
        .strength[data-level="3"] .strength-label { color: #1F7A44; }

        /* tombol "Lanjutkan dengan Google" */
        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 16px 0;
            color: var(--muted);
            font-size: .875rem;
        }
        .divider::before,
        .divider::after { content: ""; flex: 1; border-top: 1px solid var(--line); }
        .btn-google {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: var(--ink);
            background: #fff;
            border: 1.5px solid var(--line);
        }
        .btn-google:hover { background: var(--tint); }

        /* kolom kode verifikasi 6 digit */
        input.code-input {
            font-family: 'Courier New', Courier, monospace;
            font-size: 1.75rem;
            font-weight: 700;
            letter-spacing: .5em;
            text-align: center;
        }
        .notice code {
            display: block;
            margin-top: 8px;
            padding: 10px 12px;
            font-size: .8125rem;
            color: var(--ink);
            background: var(--tint);
            border-radius: 8px;
            overflow-wrap: anywhere;
        }

        /* =========================================================
           EFEK KONSER: lampu panggung, cursor, crowd, scroll
           ========================================================= */

        /* lapisan efek di belakang konten, tidak bisa diklik */
        .fx-layer { position: fixed; inset: 0; pointer-events: none; }
        .page > .beams { position: absolute; z-index: 1; overflow: hidden; }
        #sparks { z-index: 2; width: 100vw; height: 100vh; transition: opacity .5s; }

        /* lampu sorot dari atas panggung
           (tanpa filter blur / blend supaya ringan: tepi lembut dibuat dari mask yang digambar sekali) */
        .beam {
            position: absolute;
            top: -12vh;
            left: calc(var(--x) - 13vw);
            width: 26vw;
            height: 135vh;
            transform-origin: 50% 0;
            rotate: var(--r, 0deg);
            background: linear-gradient(180deg, var(--c) 0%, transparent 78%);
            clip-path: polygon(46% 0, 54% 0, 100% 100%, 0 100%);
            -webkit-mask-image: linear-gradient(90deg, transparent 8%, #000 38%, #000 62%, transparent 92%);
                    mask-image: linear-gradient(90deg, transparent 8%, #000 38%, #000 62%, transparent 92%);
            opacity: .5;
            will-change: transform, opacity;
        }
        /* layar lebar: versi gambar (dibuat JS sekali), lebih ringan daripada clip-path/mask di area besar.
           Di layar HP versi clip-path justru lebih ringan, jadi gambar hanya dipakai di layar lebar. */
        @media (min-width: 861px) {
            .beam.is-img {
                clip-path: none;
                -webkit-mask-image: none;
                        mask-image: none;
                background: var(--img) center / 100% 100% no-repeat;
            }
        }
        .beam:nth-child(1) { --x: 12%; --c: rgba(255, 138, 61, .55); --r: 18deg; }
        .beam:nth-child(2) { --x: 34%; --c: rgba(255, 92, 168, .42); --r: 7deg; }
        .beam:nth-child(3) { --x: 58%; --c: rgba(150, 120, 255, .42); --r: -6deg; }
        .beam:nth-child(4) { --x: 84%; --c: rgba(255, 196, 120, .5); --r: -17deg; }

        /* cahaya yang mengikuti cursor */
        /* lingkaran cahaya digeser dengan transform (tidak menggambar ulang seluruh layar) */
        .fx-layer.spot {
            z-index: 2;
            inset: auto;
            top: -520px; left: -520px;
            width: 1040px; height: 1040px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255, 160, 100, .13), transparent 62%);
            opacity: 0;
            transition: opacity .4s;
            will-change: transform;
        }
        .fx-layer.spot.is-on { opacity: 1; }

        /* mode ringan (perangkat lemah / hemat data): efek berat dimatikan */
        .fx-lite #sparks, .fx-lite .spot { display: none; }

        /* lingkaran cursor (cursor asli tetap tampil) */
        .cursor-ring {
            position: fixed;
            z-index: 60;
            top: 0; left: 0;
            width: 38px; height: 38px;
            margin: -19px 0 0 -19px;
            border: 1.5px solid rgba(255, 190, 140, .85);
            border-radius: 50%;
            pointer-events: none;
            opacity: 0;
            mix-blend-mode: difference;
            transition: opacity .3s, width .25s, height .25s, margin .25s, background-color .25s;
        }
        .cursor-ring.is-on { opacity: 1; }
        .cursor-ring.is-hover {
            width: 64px; height: 64px;
            margin: -32px 0 0 -32px;
            background-color: rgba(255, 138, 61, .18);
        }
        .cursor-ring.is-text { opacity: 0; }

        /* garis progres scroll di atas layar */
        .scroll-progress {
            position: fixed;
            z-index: 70;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, #FF5CA8, var(--ember), #FFD08A);
            transform-origin: 0 50%;
            transform: scaleX(var(--progress, 0));
            pointer-events: none;
        }

        /* kerumunan penonton di depan panggung */
        .crowd {
            position: absolute;
            z-index: 2;
            left: -2%; right: -2%;
            bottom: 0;
            height: calc(var(--ground-h) + 9vh);
            pointer-events: none;
        }
        .crowd svg { position: absolute; inset: auto 0 0 0; width: 100%; height: 100%; display: block; }
        .crowd .row-back { fill: #241B45; }
        .crowd .row-front { fill: var(--ground); }
        .crowd .phone { fill: #FFE9C2; }

        /* label kecil di atas judul + equalizer */
        .kicker {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin: 0 0 18px;
            padding: 6px 14px 6px 10px;
            font-size: .8125rem;
            font-weight: 600;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: #FFD9BF;
            background: rgba(255, 255, 255, .06);
            border: 1px solid rgba(255, 255, 255, .14);
            border-radius: 999px;
            backdrop-filter: blur(6px);
        }
        .live-dot {
            width: 8px; height: 8px;
            border-radius: 50%;
            background: #FF4D6D;
            box-shadow: 0 0 0 0 rgba(255, 77, 109, .6);
            animation: live 1.6s infinite;
        }
        @keyframes live {
            70%  { box-shadow: 0 0 0 10px rgba(255, 77, 109, 0); }
            100% { box-shadow: 0 0 0 0 rgba(255, 77, 109, 0); }
        }
        .eq { display: inline-flex; align-items: flex-end; gap: 3px; height: 14px; }
        .eq i { width: 3px; height: 100%; background: var(--ember); border-radius: 2px; transform-origin: 50% 100%; transform: scaleY(.4); }

        /* huruf judul bisa "melompat" saat disentuh cursor */
        .event-name .char { display: inline-block; will-change: transform; }
        .event-name { cursor: default; }

        .scroll-hint {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-top: 36px;
            font-size: .875rem;
            color: #D9CBEE;
            text-decoration: none;
        }
        .scroll-hint .mouse {
            width: 22px; height: 34px;
            border: 2px solid rgba(255, 255, 255, .55);
            border-radius: 12px;
            position: relative;
        }
        .scroll-hint .mouse::after {
            content: "";
            position: absolute;
            left: 50%; top: 6px;
            width: 4px; height: 7px;
            margin-left: -2px;
            border-radius: 2px;
            background: var(--ember);
            animation: wheel 1.6s infinite;
        }
        @keyframes wheel { 0% { opacity: 0; transform: translateY(0); } 30% { opacity: 1; } 100% { opacity: 0; transform: translateY(10px); } }
        .scroll-hint:hover { color: #fff; }

        /* tiket miring 3D mengikuti cursor + kilau */
        .ticket-wrap { perspective: 1100px; }
        .ticket { position: relative; transform-style: preserve-3d; will-change: transform; }
        .ticket-glare {
            position: absolute;
            inset: 0;
            z-index: 5;
            border-radius: 22px;
            pointer-events: none;
            opacity: 0;
            mix-blend-mode: soft-light;
            background: radial-gradient(420px circle at var(--gx, 50%) var(--gy, 0%), rgba(255, 255, 255, .85), transparent 55%);
            transition: opacity .35s;
        }
        .ticket:hover .ticket-glare { opacity: .75; }
        .ticket:focus-within .ticket-glare { opacity: 0; }

        /* tombol utama berkilau */
        .btn { position: relative; overflow: hidden; isolation: isolate; transition: background-color .2s, box-shadow .25s; }
        .btn:not(.btn-quiet):not(.btn-google):not(.btn-danger)::after {
            content: "";
            position: absolute;
            inset: 0;
            z-index: -1;
            background: linear-gradient(110deg, transparent 30%, rgba(255, 255, 255, .55) 50%, transparent 70%);
            transform: translateX(-120%);
            transition: transform .7s cubic-bezier(.2, .7, .2, 1);
        }
        .btn:not(.btn-quiet):not(.btn-google):not(.btn-danger):hover::after { transform: translateX(120%); }
        .btn:not(.btn-quiet):not(.btn-google):not(.btn-danger):hover { box-shadow: 0 10px 30px -8px rgba(255, 122, 51, .75); }
        .option { transition: background-color .2s; }
        .option:hover { background: #FAF7FE; }

        /* ---------- Bagian di bawah hero (halaman pesan tiket) ---------- */
        .showcase { position: relative; z-index: 3; background: #0E0C22; }

        .marquee {
            overflow: hidden;
            padding: 18px 0;
            color: var(--ink);
            background: var(--ember);
            rotate: -2deg;
            margin: -28px -2vw 0;
            box-shadow: 0 20px 50px -20px rgba(255, 122, 51, .6);
        }
        .marquee + .marquee { background: #2B2453; color: var(--paper); rotate: 1.5deg; margin-top: -8px; box-shadow: none; }
        .marquee-track { display: flex; width: max-content; will-change: transform; }
        .marquee-track span {
            padding-right: 28px;
            font-family: var(--display);
            font-weight: 900;
            font-size: clamp(1.75rem, 4vw, 3rem);
            line-height: 1;
            letter-spacing: .02em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .section {
            max-width: 1180px;
            margin: 0 auto;
            padding: clamp(72px, 10vw, 140px) clamp(20px, 6vw, 48px) 0;
        }
        .section-label {
            margin: 0;
            font-size: .8125rem;
            font-weight: 600;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: var(--ember);
        }
        .section-title {
            margin: 10px 0 0;
            font-family: var(--display);
            font-weight: 900;
            font-size: clamp(2.75rem, 7vw, 5.5rem);
            line-height: .9;
            text-transform: uppercase;
        }
        .section-lead { margin: 16px 0 0; max-width: 46ch; color: #BFB3D6; font-size: 1.0625rem; }

        /* kartu kategori tiket */
        .zones {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 44px;
            perspective: 1000px;
        }
        .zone {
            --x: 50%; --y: 50%;
            position: relative;
            display: flex;
            flex-direction: column;
            min-height: 330px;
            padding: 28px;
            border-radius: 24px;
            background: #17143A;
            border: 1px solid rgba(255, 255, 255, .08);
            overflow: hidden;
            transform-style: preserve-3d;
            will-change: transform;
        }
        /* garis tepi yang menyala mengikuti cursor */
        .zone::before {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            padding: 1.5px;
            background: radial-gradient(260px circle at var(--x) var(--y), var(--zone-color), transparent 70%);
            -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
            -webkit-mask-composite: xor;
                    mask: linear-gradient(#000 0 0) content-box exclude, linear-gradient(#000 0 0);
            opacity: 0;
            transition: opacity .3s;
        }
        .zone::after {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(380px circle at var(--x) var(--y), color-mix(in srgb, var(--zone-color) 22%, transparent), transparent 65%);
            opacity: 0;
            transition: opacity .3s;
            pointer-events: none;
        }
        .zone:hover::before, .zone:hover::after { opacity: 1; }
        .zone > * { position: relative; z-index: 1; }
        .zone:nth-child(3n+1) { --zone-color: #FF7A33; }
        .zone:nth-child(3n+2) { --zone-color: #FF5CA8; }
        .zone:nth-child(3n+3) { --zone-color: #FFC067; }
        .zone-index { font-family: var(--display); font-weight: 700; font-size: 1rem; color: var(--zone-color); letter-spacing: .1em; }
        .zone-name {
            margin: auto 0 0;
            padding-top: 40px;
            font-family: var(--display);
            font-weight: 900;
            font-size: clamp(2.75rem, 5vw, 3.75rem);
            line-height: .9;
            text-transform: uppercase;
        }
        .zone-note { margin: 10px 0 0; color: #BFB3D6; }
        .zone-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px dashed rgba(255, 255, 255, .16);
        }
        .zone-price { font-weight: 600; font-size: 1.125rem; font-variant-numeric: tabular-nums; }
        .zone-pick {
            padding: 10px 16px;
            font: inherit;
            font-size: .9375rem;
            font-weight: 600;
            color: var(--ink);
            background: var(--zone-color);
            border: 0;
            border-radius: 999px;
            cursor: pointer;
        }
        .zone-pick:focus-visible { outline: 3px solid #fff; outline-offset: 3px; }

        /* info acara: tiga panel besar */
        .facts {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1px;
            margin-top: 44px;
            background: rgba(255, 255, 255, .1);
            border: 1px solid rgba(255, 255, 255, .1);
            border-radius: 24px;
            overflow: hidden;
        }
        .fact { padding: 30px 28px 34px; background: #120F30; }
        .fact dt { font-size: .875rem; color: #A99CC4; }
        .fact dd {
            margin: 10px 0 0;
            font-family: var(--display);
            font-weight: 700;
            font-size: clamp(1.75rem, 3vw, 2.375rem);
            line-height: 1.05;
        }

        /* langkah masuk venue */
        .steps { list-style: none; margin: 44px 0 0; padding: 0; counter-reset: step; }
        .step {
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 4px 28px;
            align-items: baseline;
            padding: 26px 0;
            border-top: 1px solid rgba(255, 255, 255, .12);
            counter-increment: step;
        }
        .step::before {
            content: "0" counter(step);
            grid-row: span 2;
            font-family: var(--display);
            font-weight: 900;
            font-size: clamp(3rem, 7vw, 5rem);
            line-height: .85;
            color: transparent;
            -webkit-text-stroke: 1.5px rgba(255, 138, 61, .9);
        }
        .step h3 { margin: 0; font-size: 1.375rem; font-weight: 600; }
        .step p { margin: 0; color: #BFB3D6; max-width: 52ch; }

        .cta-final { text-align: center; padding-bottom: clamp(80px, 10vw, 140px); }
        .cta-final .section-title { font-size: clamp(3.25rem, 10vw, 8rem); }
        .cta-final .btn { display: inline-block; width: auto; margin-top: 30px; padding: 17px 34px; }

        .site-foot {
            padding: 28px 20px 34px;
            text-align: center;
            font-size: .875rem;
            color: #8F83AA;
            border-top: 1px solid rgba(255, 255, 255, .08);
        }

        /* animasi muncul saat di-scroll (status awal sebelum dianimasikan) */
        .js [data-reveal] { opacity: 0; }
        .js .poster > * { opacity: 0; }
        .js .ticket-wrap { opacity: 0; }

        /* ---------- Realtime ---------- */
        .badge {
            display: inline-block;
            min-width: 1.5em;
            margin-left: 4px;
            padding: 1px 7px;
            font-size: .75rem;
            font-weight: 700;
            line-height: 1.5;
            text-align: center;
            color: var(--ink);
            background: var(--ember);
            border-radius: 999px;
            text-decoration: none;
            vertical-align: 1px;
        }
        .live-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-left: 8px;
            padding: 1px 9px;
            font-size: .75rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #C9F2D6;
            border: 1px solid rgba(110, 231, 160, .35);
            border-radius: 999px;
        }
        .live-status::before {
            content: "";
            width: 7px; height: 7px;
            border-radius: 50%;
            background: #4ADE80;
            box-shadow: 0 0 8px #4ADE80;
        }
        .live-status.is-off { color: #F5C6A8; border-color: rgba(255, 170, 120, .35); }
        .live-status.is-off::before { background: #F59E0B; box-shadow: none; }
        .zone-live { display: flex; align-items: center; gap: 8px; margin: 8px 0 0; font-size: .875rem; color: #D9CBEE; }
        .zone-live span[data-live-zone] { font-weight: 700; color: #fff; font-variant-numeric: tabular-nums; }
        [data-live-total], [data-live-zone], [data-live-mine] { display: inline-block; font-variant-numeric: tabular-nums; }
        .ticket-item.is-new { animation: newItem 2.4s ease-out; }
        @keyframes newItem { 0% { background: #FFE2CC; } 100% { background: transparent; } }
        .live-banner {
            margin: 0 0 16px;
            padding: 12px 16px;
            font-weight: 500;
            color: var(--ink);
            background: #FFF1D6;
            border: 1px solid #F3C98B;
            border-radius: 12px;
        }
        .live-banner.is-danger { background: #FBE3E8; border-color: #F0B3C0; color: #7A1830; }
        .live-banner button {
            margin-left: 6px;
            padding: 0;
            font: inherit;
            font-weight: 700;
            color: inherit;
            text-decoration: underline;
            background: none;
            border: 0;
            cursor: pointer;
        }
        .field-flash { animation: fieldFlash 1.6s ease-out; }
        @keyframes fieldFlash { 0% { background: #FFE2CC; } 100% { background: transparent; } }

        /* ---------- Denah venue (pilih zona) ---------- */
        .venue {
            margin: 4px 0 14px;
            padding: 14px 14px 12px;
            color: var(--paper);
            background: radial-gradient(120% 90% at 50% 0%, #2B2453 0%, #15122A 70%);
            border-radius: 16px;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .06);
        }
        .venue-head { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; margin-bottom: 6px; }
        .venue-title { font-size: .8125rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: #FFD9BF; }
        .venue-hint { font-size: .75rem; color: #A99CC4; }
        .venue-stage-wrap { position: relative; }
        .venue-map { display: block; width: 100%; height: auto; overflow: visible; }
        .venue-light { pointer-events: none; }
        .venue-stage rect { fill: #3A2F6B; stroke: rgba(255, 210, 170, .55); stroke-width: 1.2; }
        .venue-stage text {
            fill: #FFE7CF;
            font-family: var(--display);
            font-weight: 900;
            font-size: 14px;
            letter-spacing: .18em;
            text-anchor: middle;
        }
        .venue-zone { cursor: pointer; outline: none; transform-box: fill-box; transform-origin: 50% 50%; }
        .venue-shape {
            fill: color-mix(in srgb, var(--zc) 22%, transparent);
            stroke: color-mix(in srgb, var(--zc) 70%, transparent);
            stroke-width: 1.2;
            transition: fill .2s, stroke .2s, opacity .2s;
        }
        .venue-seat { fill: color-mix(in srgb, var(--zc) 75%, #fff 10%); opacity: .75; transition: opacity .2s; pointer-events: none; }
        .venue-person { fill: var(--zc); opacity: .55; pointer-events: none; }
        .venue-label {
            fill: #fff;
            font-family: var(--display);
            font-weight: 900;
            font-size: 15px;
            letter-spacing: .06em;
            text-anchor: middle;
            text-transform: uppercase;
            paint-order: stroke;
            stroke: rgba(21, 18, 42, .85);
            stroke-width: 3px;
            pointer-events: none;
        }
        .venue-zone:hover .venue-shape,
        .venue-zone:focus-visible .venue-shape { fill: color-mix(in srgb, var(--zc) 40%, transparent); stroke: var(--zc); }
        .venue-zone:focus-visible .venue-shape { stroke-width: 2.4; }
        /* zona terpilih menyala, zona lain meredup */
        .venue.has-selection .venue-zone:not(.is-selected) { opacity: .5; }
        .venue.has-selection .venue-zone:not(.is-selected):hover { opacity: .85; }
        .venue-zone.is-selected .venue-shape {
            fill: color-mix(in srgb, var(--zc) 55%, transparent);
            stroke: #fff;
            stroke-width: 2;
            filter: drop-shadow(0 0 6px var(--zc));
        }
        .venue-zone.is-selected .venue-seat { opacity: 1; fill: #fff; }
        .venue-tip {
            position: absolute;
            z-index: 3;
            min-width: 150px;
            padding: 8px 10px;
            transform: translate(-50%, -100%);
            font-size: .8125rem;
            line-height: 1.35;
            color: var(--ink);
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 10px 24px rgba(10, 6, 30, .35);
            pointer-events: none;
        }
        .venue-tip strong, .venue-tip span { display: block; }
        .venue-tip-price { font-weight: 700; }
        .venue-tip-note, .venue-tip-live { color: var(--muted); font-size: .75rem; }
        .venue-legend { display: flex; flex-wrap: wrap; gap: 6px 14px; margin: 8px 0 0; padding: 0; list-style: none; font-size: .8125rem; }
        .venue-legend li { display: flex; align-items: center; gap: 6px; cursor: pointer; color: #D9CBEE; }
        .venue-legend li.is-selected { color: #fff; font-weight: 600; }
        .venue-dot { width: 10px; height: 10px; border-radius: 3px; background: var(--zc); }
        .venue-legend-live { color: #A99CC4; font-size: .75rem; }

        /* ---------- Layar HP ---------- */
        @media (max-width: 860px) {
            .page {
                --ground-h: 110px;
                grid-template-columns: 1fr;
                gap: 32px;
                padding: 32px 20px 230px;
            }
            .poster { max-width: none; }
            .event-name { font-size: clamp(3.25rem, 16vw, 5.5rem); }
            .event-info { margin-top: 24px; gap: 12px 28px; }
            .sun { left: 50%; width: 240px; margin-left: -120px; }
            .ticket-main { padding: 26px 22px 24px; }
            .ticket-stub { padding: 22px 22px 26px; }
            .beam { width: 46vw; left: calc(var(--x) - 23vw); }
            .crowd { height: calc(var(--ground-h) + 70px); }
            .scroll-hint { display: none; }
            .zone { min-height: 280px; }
        }

        @media (prefers-reduced-motion: reduce) {
            .sun, .live-dot, .scroll-hint .mouse::after { animation: none; }
            .js [data-reveal], .js .poster > *, .js .ticket-wrap { opacity: 1; }
        }
    </style>
</head>
<body @auth data-live-stats="{{ route('live.stats') }}" @endauth>
    {{-- Lapisan efek (dekorasi saja, disembunyikan dari pembaca layar) --}}
    <div class="scroll-progress" aria-hidden="true"></div>
    <div class="fx-layer spot" aria-hidden="true"></div>
    <canvas id="sparks" class="fx-layer" aria-hidden="true"></canvas>
    <div class="cursor-ring" aria-hidden="true"></div>

    <main class="page">
        <div class="fx-layer beams" aria-hidden="true">
            <span class="beam"></span><span class="beam"></span><span class="beam"></span><span class="beam"></span>
        </div>
        <div class="sun" aria-hidden="true"></div>
        <div class="ground" aria-hidden="true"></div>
        <div class="crowd" aria-hidden="true"></div>

        <section class="poster" aria-label="Info konser">
            <p class="kicker">
                <span class="live-dot"></span>
                Live · Open air
                <span class="eq"><i></i><i></i><i></i><i></i><i></i></span>
            </p>
            <h1 class="event-name">{{ config('konser.name') }}</h1>
            <p class="tagline">{{ config('konser.tagline') }}</p>
            <dl class="event-info">
                <div><dt>Tanggal</dt><dd>{{ config('konser.date') }}</dd></div>
                <div><dt>Open gate</dt><dd>{{ config('konser.gate') }}</dd></div>
                <div><dt>Lokasi</dt><dd>{{ config('konser.venue') }}</dd></div>
                @auth
                    <div><dt>Tiket terpesan</dt><dd><span data-live-total>…</span></dd></div>
                @endauth
            </dl>
            @hasSection('showcase')
                <a class="scroll-hint" href="#zona"><span class="mouse" aria-hidden="true"></span> Scroll untuk lihat zona tiket</a>
            @endif
        </section>

        <section class="ticket-wrap">
            {{-- Bar akun: nama user + menu, atau link masuk/daftar untuk tamu --}}
            <nav class="account-bar" aria-label="Akun">
                @auth
                    <span>Halo, {{ auth()->user()->name }} <span class="live-status" data-live-status hidden>Live</span></span>
                    <a href="{{ route('register.create') }}">Pesan tiket</a>
                    <a href="{{ route('tickets.index') }}">Tiket saya <span class="badge" data-live-mine>{{ auth()->user()->registrations()->count() }}</span></a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Masuk</a>
                    <a href="{{ route('signup') }}">Daftar akun</a>
                @endauth
            </nav>

            @if (session('status'))
                <p class="flash" role="status">{{ session('status') }}</p>
            @endif

            @yield('content')
        </section>
    </main>

    @hasSection('showcase')
        <div class="showcase">
            @yield('showcase')
        </div>
    @endif

    <footer class="site-foot">{{ config('konser.name') }} · {{ config('konser.venue') }}</footer>

    @stack('scripts')
</body>
</html>
