<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Arazi Family Reflexology — Segera Hadir</title>
  <meta name="description" content="Website Arazi Family Reflexology sedang dalam masa pengembangan oleh Gulabed Media Teknologi (GMT).">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Plus+Jakarta+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg1: #0d2420;
      --bg2: #163a33;
      --gold: #d8b878;
      --text: #eef4f1;
      --muted: #a9c2ba;
      --card: rgba(255, 255, 255, 0.06);
      --border: rgba(255, 255, 255, 0.12);
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box
    }

    html,
    body {
      height: 100%
    }

    body {
      font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
      color: var(--text);
      background: radial-gradient(ellipse at top, var(--bg2) 0%, var(--bg1) 60%, #081815 100%);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 40px 20px;
      overflow-x: hidden;
      position: relative;
    }

    /* soft decorative circles */
    .orb {
      position: fixed;
      border-radius: 50%;
      filter: blur(80px);
      opacity: .35;
      z-index: 0;
      pointer-events: none
    }

    .orb.a {
      width: 380px;
      height: 380px;
      background: #2f7a68;
      top: -120px;
      left: -100px;
      animation: float 14s ease-in-out infinite
    }

    .orb.b {
      width: 320px;
      height: 320px;
      background: #8a6d3b;
      bottom: -120px;
      right: -80px;
      animation: float 18s ease-in-out infinite reverse
    }

    @keyframes float {

      0%,
      100% {
        transform: translate(0, 0)
      }

      50% {
        transform: translate(30px, 40px)
      }
    }

    main {
      position: relative;
      z-index: 1;
      width: 100%;
      max-width: 820px;
      text-align: center
    }

    .badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 8px 18px;
      border: 1px solid var(--border);
      border-radius: 999px;
      background: var(--card);
      font-size: 13px;
      letter-spacing: .08em;
      text-transform: uppercase;
      color: var(--gold);
      margin-bottom: 28px;
    }

    .dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: var(--gold);
      animation: pulse 1.8s infinite
    }

    @keyframes pulse {
      0% {
        box-shadow: 0 0 0 0 rgba(216, 184, 120, .6)
      }

      70% {
        box-shadow: 0 0 0 10px rgba(216, 184, 120, 0)
      }

      100% {
        box-shadow: 0 0 0 0 rgba(216, 184, 120, 0)
      }
    }

    h1 {
      font-family: 'Cormorant Garamond', serif;
      font-weight: 600;
      font-size: clamp(38px, 7vw, 68px);
      line-height: 1.05;
      letter-spacing: .01em;
    }

    h1 span {
      color: var(--gold)
    }

    .lead {
      margin: 20px auto 0;
      max-width: 560px;
      color: var(--muted);
      font-size: clamp(15px, 2.2vw, 18px);
      line-height: 1.7;
      font-weight: 300;
    }

    .countdown {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 14px;
      margin: 44px auto 0;
      max-width: 620px;
    }

    .unit {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 18px;
      padding: 22px 8px 16px;
      backdrop-filter: blur(6px);
    }

    .num {
      font-family: 'Cormorant Garamond', serif;
      font-weight: 600;
      font-size: clamp(36px, 7vw, 58px);
      line-height: 1;
      font-variant-numeric: tabular-nums;
    }

    .label {
      margin-top: 8px;
      font-size: 12px;
      letter-spacing: .14em;
      text-transform: uppercase;
      color: var(--muted)
    }

    .target {
      margin-top: 18px;
      font-size: 14px;
      color: var(--muted)
    }

    .target strong {
      color: var(--text);
      font-weight: 500
    }

    .done {
      display: none;
      margin-top: 44px;
      font-size: 20px;
      color: var(--gold)
    }

    footer {
      position: relative;
      z-index: 1;
      margin-top: 64px;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 14px;
    }

    footer small {
      font-size: 12px;
      letter-spacing: .12em;
      text-transform: uppercase;
      color: var(--muted)
    }

    footer img {
      width: 200px;
      max-width: 60vw;
      height: auto;
      opacity: .95;
      transition: opacity .2s
    }

    footer a:hover img {
      opacity: 1
    }

    .copy {
      font-size: 12px;
      color: rgba(169, 194, 186, .7);
      margin-top: 6px
    }

    @media (max-width:520px) {
      .countdown {
        gap: 8px
      }

      .unit {
        padding: 16px 4px 12px;
        border-radius: 14px
      }

      .label {
        font-size: 10px;
        letter-spacing: .08em
      }
    }
  </style>
</head>

<body>
  <div class="orb a"></div>
  <div class="orb b"></div>

  <main>
    <div class="badge"><span class="dot"></span>Dalam Masa Pengembangan</div>

    <h1>Arazi Family <span>Reflexology</span></h1>
    <p class="lead">
      Website kami sedang dipersiapkan agar Anda dapat lebih mudah mengenal layanan
      refleksi keluarga kami. Nantikan kehadirannya segera.
    </p>

    <div class="countdown" id="countdown" aria-live="polite">
      <div class="unit">
        <div class="num" id="days">00</div>
        <div class="label">Hari</div>
      </div>
      <div class="unit">
        <div class="num" id="hours">00</div>
        <div class="label">Jam</div>
      </div>
      <div class="unit">
        <div class="num" id="minutes">00</div>
        <div class="label">Menit</div>
      </div>
      <div class="unit">
        <div class="num" id="seconds">00</div>
        <div class="label">Detik</div>
      </div>
    </div>
    <p class="target" id="target">Perkiraan rilis: <strong>{{ $targetDateString}}</strong></p>
    <p class="done" id="done">Website segera diluncurkan. Terima kasih atas kesabaran Anda!</p>
  </main>

  <footer>
    <small>Dikembangkan oleh</small>
    <a href="https://gulabedmediatek.com" target="_blank" rel="noopener">
      <img src="https://gulabedmediatek.com/wp-content/uploads/2025/07/LOGO-GMT-WHITE-scaled-768x242.png"
        alt="Gulabed Media Teknologi (GMT)">
    </a>
    <div class="copy">&copy; <span id="year"></span> Arazi Family Reflexology</div>
  </footer>

  <!-- hidden input for js -->
  <input type="hidden" id="targetDate" value="{{$targetDate}}">

  <script>
    const el = id => document.getElementById(id);
    const pad = n => String(n).padStart(2, '0');

    // Parse "YYYY-MM-DD HH:mm:ss" as *local* time (consistent across browsers)
    function parseLocal(s) {
      const m = s.match(/(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?/);
      if (!m) return new Date(s);
      return new Date(+m[1], m[2] - 1, +m[3], +m[4], +m[5], +(m[6] || 0));
    }

    const target = parseLocal(el('targetDate').value).getTime();

    let timer; // declare before tick uses it

    function tick() {
      const diff = target - Date.now();
      if (diff <= 0) {
        el('countdown').style.display = 'none';
        el('target').style.display = 'none';
        el('done').style.display = 'block';
        clearInterval(timer);
        return;
      }
      el('days').textContent = pad(Math.floor(diff / 86400000));
      el('hours').textContent = pad(Math.floor(diff / 3600000) % 24);
      el('minutes').textContent = pad(Math.floor(diff / 60000) % 60);
      el('seconds').textContent = pad(Math.floor(diff / 1000) % 60);
    }

    el('year').textContent = new Date().getFullYear();
    tick();
    timer = setInterval(tick, 1000);
  </script>
</body>


<script>
  document.addEventListener('DOMContentLoaded', async () => {
    const port = await navigator.serial.requestPort();
    await port.open({
      baudRate: 9600
    });
    const encoder = new TextEncoder();
    await port.writable.getWriter().write(encoder.encode('\x1B\x40Hello\n\x1D\x56\x00'));
  });
</script>

</html>