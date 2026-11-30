<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $settings->site_title ?? 'Arazi Family Reflexology' }} — Refleksi & Pijat Keluarga</title>
    <meta name="description" content="{{ $settings->site_description ?? 'Arazi Family Reflexology — layanan refleksi dan pijat untuk seluruh keluarga. Reservasi mudah via WhatsApp.' }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --green: #163a33;
            --green-dark: #0d2420;
            --green-soft: #e7efec;
            --gold: #c9a25f;
            --gold-light: #e6cd98;
            --cream: #faf7f1;
            --text: #1d2a26;
            --muted: #5d6d67;
            --border: #e5ddcf;
            --wa: #25d366;
            --radius: 18px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box
        }

        html {
            scroll-behavior: smooth
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            color: var(--text);
            background: var(--cream);
            line-height: 1.6
        }

        a {
            color: inherit;
            text-decoration: none
        }

        .container {
            width: 100%;
            max-width: 1120px;
            margin: 0 auto;
            padding: 0 20px
        }

        h1,
        h2,
        h3 {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 700;
            line-height: 1.15
        }

        .eyebrow {
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: var(--gold)
        }

        /* buttons */
        .btn {
            display: inline-flex;
            white-space: nowrap;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 14px 24px;
            border-radius: 999px;
            font-weight: 600;
            font-size: 15px;
            transition: transform .15s, box-shadow .15s, background .15s;
            cursor: pointer;
            border: none
        }

        .btn:hover {
            transform: translateY(-2px)
        }

        .btn-wa {
            background: var(--wa);
            color: #fff;
            box-shadow: 0 10px 24px -10px rgba(37, 211, 102, .7)
        }

        .btn-wa:hover {
            background: #1fbe5b
        }

        .btn-ghost {
            background: transparent;
            color: #fff;
            border: 1px solid rgba(255, 255, 255, .35)
        }

        .btn-ghost:hover {
            background: rgba(255, 255, 255, .08)
        }

        .btn-outline {
            background: #fff;
            color: var(--green);
            border: 1px solid var(--border)
        }

        .btn-outline:hover {
            border-color: var(--gold)
        }

        .btn svg {
            width: 18px;
            height: 18px;
            flex-shrink: 0
        }

        /* nav */
        header {
            position: sticky;
            top: 0;
            z-index: 50;
            background: rgba(13, 36, 32, .92);
            backdrop-filter: blur(8px)
        }

        .nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 68px
        }

        .brand {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 700;
            font-size: 22px;
            color: #fff;
            letter-spacing: .02em
        }

        .brand span {
            color: var(--gold-light)
        }

        .nav-links {
            display: flex;
            gap: 28px;
            align-items: center
        }

        .nav-links a {
            color: rgba(255, 255, 255, .8);
            font-size: 14px;
            font-weight: 500
        }

        .nav-links a:hover {
            color: #fff
        }

        .nav-links .btn {
            padding: 10px 18px;
            font-size: 14px
        }

        @media (max-width:760px) {
            .nav-links a:not(.btn) {
                display: none
            }
        }

        /* hero */
        .hero {
            position: relative;
            overflow: hidden;
            color: #fff;
            background: radial-gradient(ellipse at 80% 0%, #24594d 0%, var(--green) 45%, var(--green-dark) 100%)
        }

        .hero::after {
            content: "";
            position: absolute;
            width: 520px;
            height: 520px;
            border-radius: 50%;
            background: rgba(201, 162, 95, .18);
            filter: blur(90px);
            bottom: -220px;
            left: -160px
        }

        .hero .container {
            position: relative;
            z-index: 1;
            padding-top: 96px;
            padding-bottom: 104px;
            text-align: center
        }

        .hero h1 {
            font-size: clamp(40px, 7vw, 72px);
            margin-top: 14px
        }

        .hero h1 span {
            color: var(--gold-light)
        }

        .hero p {
            max-width: 600px;
            margin: 20px auto 0;
            color: rgba(255, 255, 255, .78);
            font-size: clamp(15px, 2vw, 18px)
        }

        .hero .actions {
            margin-top: 36px;
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap
        }

        /* sections */
        section {
            padding: 88px 0
        }

        .section-head {
            text-align: center;
            max-width: 620px;
            margin: 0 auto 48px
        }

        .section-head h2 {
            font-size: clamp(32px, 5vw, 46px);
            color: var(--green);
            margin-top: 8px
        }

        .section-head p {
            color: var(--muted);
            margin-top: 12px
        }

        /* services */
        .grid {
            display: grid;
            gap: 20px
        }

        .services {
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr))
        }

        .card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 28px
        }

        .service .icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: var(--green-soft);
            display: grid;
            place-items: center;
            color: var(--green);
            margin-bottom: 18px
        }

        .service .icon svg {
            width: 24px;
            height: 24px
        }

        .service h3 {
            font-size: 24px;
            color: var(--green)
        }

        .service p {
            color: var(--muted);
            font-size: 14.5px;
            margin-top: 6px
        }

        /* why */
        .why {
            background: var(--green-soft)
        }

        .why-list {
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr))
        }

        .why-item {
            display: flex;
            gap: 14px;
            align-items: flex-start
        }

        .why-item .check {
            flex-shrink: 0;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: var(--green);
            color: var(--gold-light);
            display: grid;
            place-items: center;
            font-size: 14px;
            margin-top: 2px
        }

        .why-item h4 {
            font-size: 16px;
            color: var(--green)
        }

        .why-item p {
            font-size: 14px;
            color: var(--muted)
        }

        /* branches */
        .branches {
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr))
        }

        .branch {
            padding: 0;
            overflow: hidden;
            display: flex;
            flex-direction: column
        }

        .branch iframe {
            width: 100%;
            height: 190px;
            border: 0;
            display: block;
            background: var(--green-soft)
        }

        .branch .body {
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            flex: 1
        }

        .branch .city {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: var(--gold)
        }

        .branch h3 {
            font-size: 26px;
            color: var(--green);
            margin-top: -4px
        }

        .branch .row {
            display: flex;
            gap: 10px;
            font-size: 14.5px;
            color: var(--muted)
        }

        .branch .row svg {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
            color: var(--green);
            margin-top: 2px
        }

        .branch .actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: auto;
            padding-top: 8px
        }

        .branch .actions .btn {
            height: 46px;
            padding: 0 14px;
            font-size: 14px;
            gap: 8px;
            white-space: nowrap;
            box-shadow: none
        }

        .branch .actions .btn:hover {
            transform: none
        }

        .branch .actions .btn-wa:hover {
            box-shadow: 0 8px 18px -10px rgba(37, 211, 102, .8)
        }

        /* cta */
        .cta {
            background: var(--green-dark);
            color: #fff;
            text-align: center
        }

        .cta h2 {
            font-size: clamp(32px, 5vw, 48px)
        }

        .cta h2 span {
            color: var(--gold-light)
        }

        .cta p {
            color: rgba(255, 255, 255, .75);
            margin: 14px auto 30px;
            max-width: 520px
        }

        /* footer */
        footer {
            background: #081815;
            color: rgba(255, 255, 255, .65);
            padding: 36px 0;
            font-size: 13px
        }

        .foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap
        }

        .dev {
            display: flex;
            align-items: center;
            gap: 12px
        }

        .dev img {
            height: 28px;
            width: auto
        }

        .dev .gmt-text {
            display: none;
            color: #fff;
            font-weight: 600
        }

        /* floating wa */
        .wa-float {
            position: fixed;
            right: 20px;
            bottom: 20px;
            z-index: 60;
            width: 58px;
            height: 58px;
            border-radius: 50%;
            background: var(--wa);
            display: grid;
            place-items: center;
            box-shadow: 0 12px 28px -8px rgba(0, 0, 0, .35);
            transition: transform .15s
        }

        .wa-float:hover {
            transform: scale(1.07)
        }

        .wa-float svg {
            width: 30px;
            height: 30px;
            color: #fff
        }
    </style>
</head>

<body>

    @php
    $waNumber = $settings->wa_number ?? '6281234567890';
    $waMessage = $settings->wa_message ?? 'Halo Arazi Family Reflexology, saya ingin reservasi.';
    $waLink = fn($num, $msg) => 'https://wa.me/' . $num . '?text=' . urlencode($msg);
    $mainWa = $waLink($waNumber, $waMessage);

    $fmtPhone = function ($n) {
    $local = preg_replace('/^62/', '0', (string) $n);
    return preg_replace('/(\d{4})(\d{4})(\d+)/', '$1-$2-$3', $local);
    };
    @endphp

    <header>
        <div class="container nav">
            <a href="#" class="brand">{{ $settings->brand_name }} <span>{{ $settings->brand_sub}}</span></a>
            <nav class="nav-links">
                <a href="#layanan">Layanan</a>
                <a href="#cabang">Lokasi</a>
                <a class="btn btn-wa" href="{{ $mainWa }}" target="_blank" rel="noopener">Reservasi</a>
            </nav>
        </div>
    </header>

    <section class="hero">
        <div class="container">
            <div class="eyebrow">Refleksi &amp; Pijat Keluarga</div>
            <h1>Rileks Bersama <span>Keluarga</span></h1>
            <p>Lepaskan penat dengan layanan refleksi dan pijat oleh terapis berpengalaman. Nyaman untuk Ayah, Ibu, hingga si kecil.</p>
            <div class="actions">
                <a class="btn btn-wa" href="{{ $mainWa }}" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="currentColor">
                        <use href="#i-wa" />
                    </svg>Reservasi via WhatsApp</a>
                <a class="btn btn-ghost" href="#cabang">Lihat Lokasi Cabang</a>
            </div>
        </div>
    </section>

    <section id="layanan">
        <div class="container">
            <div class="section-head">
                <div class="eyebrow">Layanan Kami</div>
                <h2>Perawatan untuk Semua Usia</h2>
                <p>Pilih layanan sesuai kebutuhan Anda. Tanyakan detail durasi dan harga lewat WhatsApp.</p>
            </div>
            <div class="grid services">
                @foreach (($settings->services ?? config('arazi.services', [])) as $service)
                <div class="card service">
                    <div class="icon"><svg>
                            <use href="#{{ $service['icon'] ?? 'i-foot' }}" />
                        </svg></div>
                    <h3>{{ $service['name'] }}</h3>
                    <p>{{ $service['desc'] }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="why">
        <div class="container">
            <div class="section-head">
                <div class="eyebrow">Kenapa Arazi</div>
                <h2>Nyaman, Bersih, Terpercaya</h2>
            </div>
            <div class="grid why-list">
                <div class="why-item">
                    <div class="check">✓</div>
                    <div>
                        <h4>Terapis Berpengalaman</h4>
                        <p>Ditangani terapis terlatih dengan teknik yang tepat.</p>
                    </div>
                </div>
                <div class="why-item">
                    <div class="check">✓</div>
                    <div>
                        <h4>Ramah Keluarga</h4>
                        <p>Suasana nyaman untuk dewasa maupun anak-anak.</p>
                    </div>
                </div>
                <div class="why-item">
                    <div class="check">✓</div>
                    <div>
                        <h4>Tempat Bersih</h4>
                        <p>Ruangan dan perlengkapan selalu dijaga kebersihannya.</p>
                    </div>
                </div>
                <div class="why-item">
                    <div class="check">✓</div>
                    <div>
                        <h4>Reservasi Mudah</h4>
                        <p>Cukup chat WhatsApp, atur jadwal sesuai waktu Anda.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="cabang">
        <div class="container">
            <div class="section-head">
                <div class="eyebrow">Lokasi</div>
                <h2>Cabang Kami</h2>
                <p>Kunjungi cabang terdekat atau hubungi langsung untuk reservasi.</p>
            </div>
            <div class="grid branches">
                @forelse ($cabangs as $cabang)
                @php
                $num = $cabang->no_telp;
                $msg = 'Halo ' . $cabang->name . ', saya ingin reservasi.';
                $mapsUrl = $cabang->link_google_maps;

                $lat = $cabang->latitude;
                $lng = $cabang->longitude;

                $embed = 'https://maps.google.com/maps?q=' . $lat . ',' . $lng . '&z=15&output=embed';
                @endphp
                <div class="card branch">
                    <iframe src="{{ $embed }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta {{ $cabang->name }}"></iframe>
                    <div class="body">
                        <div class="city">{{ $cabang->kota }}</div>
                        <h3>{{ $cabang->name }}</h3>
                        <div class="row"><svg>
                                <use href="#i-pin" />
                            </svg><span>{{ $cabang->alamat }}</span></div>
                        <div class="row"><svg>
                                <use href="#i-phone" />
                            </svg><span>{{ $fmtPhone($num) }}</span></div>
                        <div class="actions">
                            <a class="btn btn-wa" href="{{ $waLink($num, $msg) }}" target="_blank" rel="noopener"><svg>
                                    <use href="#i-wa" />
                                </svg>WhatsApp</a>
                            <a class="btn btn-outline" href="{{ $mapsUrl }}" target="_blank" rel="noopener"><svg>
                                    <use href="#i-map" />
                                </svg>Lihat Rute</a>
                        </div>
                    </div>
                </div>
                @empty
                <div class="card" style="grid-column:1/-1;text-align:center;color:var(--muted)">
                    Belum ada cabang tersedia.
                </div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="cta">
        <div class="container">
            <h2>Siap untuk <span>Rileks?</span></h2>
            <p>Hubungi kami sekarang dan dapatkan jadwal terbaik untuk Anda dan keluarga.</p>
            <a class="btn btn-wa" href="{{ $mainWa }}" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="currentColor">
                    <use href="#i-wa" />
                </svg>Chat WhatsApp Sekarang</a>
        </div>
    </section>

    <footer>
        <div class="container foot">
            <div>&copy; {{ date('Y') }} {{ $settings->brand_name ?? 'Arazi Family Reflexology' }}</div>
            <a class="dev" href="https://gulabedmediatek.com" target="_blank" rel="noopener">
                <span>Dikembangkan oleh</span>
                <img src="https://gulabedmediatek.com/wp-content/uploads/2025/07/LOGO-GMT-WHITE-scaled-768x242.png"
                    alt="GMT" onerror="this.style.display='none';this.nextElementSibling.style.display='inline'">
                <span class="gmt-text">Gulabed Media Teknologi (GMT)</span>
            </a>
        </div>
    </footer>

    <a class="wa-float" href="{{ $mainWa }}" target="_blank" rel="noopener" aria-label="Chat WhatsApp"><svg viewBox="0 0 24 24" fill="currentColor">
            <use href="#i-wa" />
        </svg></a>

    <!-- icons -->
    <svg width="0" height="0" style="position:absolute">
        <symbol id="i-wa" viewBox="0 0 24 24">
            <path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.88-.79-1.48-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.14-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.3 1.26.49 1.7.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35zM12.05 21.5h-.01a9.4 9.4 0 0 1-4.8-1.31l-.34-.2-3.57.93.95-3.48-.22-.36a9.39 9.39 0 0 1-1.44-5.01c0-5.2 4.23-9.43 9.44-9.43 2.52 0 4.89.98 6.67 2.77a9.37 9.37 0 0 1 2.76 6.67c0 5.2-4.24 9.42-9.44 9.42zm8.03-17.45A11.27 11.27 0 0 0 12.05.72C5.8.72.7 5.8.7 12.06c0 2 .52 3.95 1.52 5.67L.6 23.28l5.68-1.49a11.32 11.32 0 0 0 5.77 1.5h.01c6.25 0 11.34-5.09 11.34-11.34 0-3.03-1.18-5.88-3.32-8.02z" />
        </symbol>
        <symbol id="i-pin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21z" />
            <circle cx="12" cy="9.5" r="2.5" />
        </symbol>
        <symbol id="i-phone" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z" />
        </symbol>
        <symbol id="i-map" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2z" />
            <path d="M9 4v14M15 6v14" />
        </symbol>
        <symbol id="i-foot" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M8 21c-2.5 0-4-2-4-4.5S6 12 6 9s1-5 3-5 3 2 3 4.5-1 4-1 6.5 1 3 1 3.5-1.5 2.5-4 2.5z" />
            <circle cx="15" cy="5" r="1.3" />
            <circle cx="18" cy="7" r="1.1" />
            <circle cx="19.5" cy="10.5" r="1" />
        </symbol>
        <symbol id="i-hand" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M18 11V6a2 2 0 0 0-4 0v5M14 10V4a2 2 0 0 0-4 0v6M10 10.5V6a2 2 0 0 0-4 0v8a8 8 0 0 0 16 0v-3a2 2 0 0 0-4 0" />
        </symbol>
        <symbol id="i-family" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="8" cy="6" r="2.5" />
            <circle cx="16" cy="6" r="2.5" />
            <circle cx="12" cy="13" r="2" />
            <path d="M4 21v-5a4 4 0 0 1 4-4M20 21v-5a4 4 0 0 0-4-4M9 21v-2a3 3 0 0 1 6 0v2" />
        </symbol>
        <symbol id="i-home" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z" />
        </symbol>
    </svg>

</body>


</html>