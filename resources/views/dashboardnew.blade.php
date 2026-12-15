@php
    // Format: judul => [[label, ikon Font Awesome], ...]
    $sections = [
        'Weather & Briefing' => [
            ['Weather Image', 'fa-cloud'], ['Streamline', 'fa-map'],
            ['METAR / TAFOR', 'fa-cloud-arrow-down'], ['BMKG TAF', 'fa-map'],
        ],
        'Clearance & Flight Information' => [
            ['Approach Charts', 'fa-chart-line'], ['NOTAM', 'fa-newspaper'],
            ['Chronos', 'fa-map'], ['Electronic Flight Plan', 'fa-id-card'],
        ],
        'Flight Tracking' => [
            ['Flightradar24', 'fa-tower-broadcast', 'https://www.flightradar24.com/-2.93%2C114.3/5'],
            ['RadarBox', 'fa-tower-broadcast', 'https://www.airnavradar.com'],
            ['SkyTrac', 'fa-object-group', 'https://skyweb.skytrac.ca/Login.aspx?security=ssl'],
            ['Volcanic Ash', 'fa-mountain', 'https://abu.cikoytew.my.id'],
        ],
        'Operations Tools' => [
            ['Fuel Weight Converter', 'fa-calculator'], ['Speed Calculator', 'fa-calculator'],
            [
                'Technical Knowledge Check',
                'fa-clipboard-question',
                route('tkc.biodata'),
                true,
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portal IAT | Indonesia Air Transport</title>
    <link rel="icon" href="/logo-only.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root { --ink:#142c3e; --navy:#0c2c45; --blue:#1f497a; --red:#b30937; --cyan:#168bb5; --muted:#637583; --line:#d8e1e7; }
        * { box-sizing:border-box; margin:0; padding:0; }
        html { scroll-behavior:smooth; scroll-padding-top:90px; }
        body { min-height:100vh; background:linear-gradient(180deg,#f7f9fa 0%,#edf2f5 100%); color:var(--ink); font-family:"DM Sans",sans-serif; }
        a { color:inherit; text-decoration:none; }
        a:focus-visible, button:focus-visible { outline:3px solid #e25868; outline-offset:3px; }
        .navbar { position:sticky; top:0; z-index:100; background:rgba(255,255,255,.96); border-bottom:1px solid var(--line); backdrop-filter:blur(14px); }
        .nav-inner { display:flex; max-width:1280px; min-height:78px; align-items:center; justify-content:space-between; gap:28px; margin:auto; padding:0 28px; flex-wrap:wrap; }
        .brand { display:flex; align-items:center; gap:12px; flex-shrink:0; }
        .brand-logo { display:block; width:80px; height:42px; object-fit:contain; }
        .brand-copy strong { display:block; color:var(--ink); font-family:"Barlow Condensed",sans-serif; font-size:23px; line-height:1; }
        .brand-copy small { display:block; margin-top:5px; color:var(--muted); font-size:9px; font-weight:700; letter-spacing:.12em; }
        .menu { display:flex; align-items:center; gap:24px; margin-left:auto; }
        .menu a { padding:30px 0 27px; border-bottom-width:2px; color:#526574; font-size:11px; letter-spacing:.08em; }
        .menu a:hover, .menu a.active { color:var(--blue); border-color:var(--red); }
        .nav-right { display:flex; align-items:center; gap:10px; }
        .nav-right .pill, .nav-right .avatar { display:none; }
        .signin { display:inline-flex; min-height:42px; align-items:center; justify-content:center; gap:10px; padding:0 16px; border-radius:5px; background:var(--red); color:#fff; font-size:12px; font-weight:700; transition:background 160ms ease,transform 160ms ease; }
        .signin:hover, .hero-signin:hover { transform:translateY(-1px); background:#8d082d; }
        .toggle { display:none; width:42px; height:42px; place-items:center; border:1px solid var(--line); border-radius:5px; background:#fff; color:var(--ink); cursor:pointer; }
        .hero { position:relative; isolation:isolate; display:grid; min-height:330px; grid-template-columns:minmax(0,1fr) 260px; align-items:center; gap:64px; padding:54px max(28px,calc((100vw - 1224px)/2)); overflow:hidden; background:linear-gradient(115deg,#0c2c45 0%,#164260 62%,#0d304b 100%); text-align:left; }
        .hero::before { content:""; position:absolute; z-index:-1; top:45%; right:-4%; width:44%; border-top:1px dashed rgba(178,218,231,.42); transform:rotate(-29deg); pointer-events:none; }
        .hero::after { content:"\f072"; position:absolute; z-index:-1; top:25%; right:23%; color:rgba(178,218,231,.55); font-family:"Font Awesome 6 Free"; font-size:20px; font-weight:900; transform:rotate(-29deg); pointer-events:none; }
        .hero-copy { max-width:680px; }
        .hero h1 { margin:18px 0 10px; color:#fff; font-family:"Barlow Condensed",sans-serif; font-size:62px; font-weight:600; line-height:1; }
        .hero-copy > p { max-width:540px; color:#c7d7e0; font-size:14px; line-height:1.75; }
        .hero-signin { display:inline-flex; min-height:43px; align-items:center; gap:12px; margin-top:22px; padding:0 16px; border-radius:4px; background:var(--red); color:#fff; font-size:12px; font-weight:700; transition:background 150ms ease,transform 150ms ease; }
        .hero-signin:hover { transform:translateY(-1px); background:#8d082d; }
        .hero-clock { padding:6px 0 6px 24px; border-left:1px solid rgba(202,225,236,.28); color:#fff; }
        .clock-label { display:flex; align-items:center; gap:8px; color:#a9c5d2; font-size:9px; font-weight:700; letter-spacing:.12em; }
        .clock-live { width:7px; height:7px; border-radius:50%; background:#53d49b; box-shadow:0 0 0 4px rgba(83,212,155,.12); }
        #clock { display:block; margin-top:12px; color:#fff; font-family:"Barlow Condensed",sans-serif; font-size:48px; font-weight:600; line-height:1; }
        #clock-date { display:block; margin-top:8px; color:#d5e0e6; font-size:12px; }
        .clock-zone { display:block; margin-top:12px; color:#8ca9b9; font-size:9px; letter-spacing:.08em; }
        main { display:grid; max-width:1280px; grid-template-columns:minmax(0,1fr); align-items:start; margin:auto; padding:8px 28px 48px; }
        main > section { min-width:0; padding:34px 0 24px; border-bottom:1px solid var(--line); scroll-margin-top:92px; }
        .section-heading { display:flex; align-items:center; gap:14px; margin-bottom:16px; }
        .section-heading::before { content:""; width:4px; height:29px; flex:none; background:var(--red); }
        h2 { color:var(--ink); font-family:"Barlow Condensed",sans-serif; font-size:34px; font-weight:600; line-height:1.1; }
        .grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:0 24px; }
        .tile { display:grid; min-height:62px; grid-template-columns:34px minmax(0,1fr) 16px; align-items:center; gap:12px; padding:10px 0; border-bottom:1px solid #e3e9ed; background:transparent; color:#263f50; font-size:14px; font-weight:600; line-height:1.4; transition:color 150ms ease,padding 150ms ease; }
        .tile:last-child { border-bottom:0; }
        .tile:hover { padding-right:3px; padding-left:3px; background:transparent; color:var(--red); }
        .circle { display:grid; width:31px; height:31px; place-items:center; border-radius:4px; background:#e3edf2; color:var(--blue); font-size:13px; }
        .tile:nth-child(4n+2) .circle { background:#f8e9ed; color:var(--red); }
        .tile:nth-child(4n+3) .circle { background:#e8f4f3; color:#267c76; }
        .tile-arrow { color:#83939e; font-size:10px; text-align:right; }
        footer { padding:0 28px; background:#091f32; color:#b6c7d1; text-align:left; }
        .footer-inner { max-width:1280px; min-height:68px; margin:auto; display:flex; align-items:center; justify-content:space-between; gap:16px; font-size:11px; }
        footer strong { color:#fff; font-family:"Barlow Condensed",sans-serif; font-size:19px; }
        footer a { color:#fff; font-weight:700; }
        @media (max-width:1000px) {
            .nav-inner { min-height:70px; gap:12px; }
            .toggle { display:grid; }
            .menu { display:none; order:3; flex-basis:100%; align-items:flex-start; flex-direction:column; gap:0; margin:0; padding:2px 0 14px; }
            .menu.open { display:flex; }
            .menu a { width:100%; padding:11px 0; border:0; }
            .hero { min-height:300px; grid-template-columns:minmax(0,1fr) 210px; gap:30px; }
            .grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:0 22px; }
        }
        @media (max-width:700px) {
            .nav-inner { padding:0 16px; gap:8px; }
            .brand { gap:8px; }
            .brand-logo { width:58px; height:34px; }
            .brand-copy strong { font-size:20px; }
            .brand-copy small { font-size:7px; }
            .signin { min-height:38px; padding:0 11px; font-size:11px; }
            .toggle { width:38px; height:38px; }
            .menu { width:100%; }
            .hero { min-height:0; grid-template-columns:1fr; gap:24px; padding:40px 20px 28px; }
            .hero h1 { font-size:48px; }
            .hero-clock { display:grid; grid-template-columns:1fr auto; gap:3px 14px; padding:13px 0 0; border-top:1px solid rgba(202,225,236,.28); border-left:0; }
            .clock-label { grid-column:1 / -1; }
            #clock { grid-column:1; grid-row:2 / span 2; margin-top:5px; font-size:40px; }
            #clock-date { grid-column:2; grid-row:2; margin:0; text-align:right; font-size:11px; }
            .clock-zone { grid-column:2; grid-row:3; margin:0; text-align:right; }
            main { grid-template-columns:1fr; padding:0 20px 32px; }
            main > section { padding:26px 0 18px; }
            h2 { font-size:29px; }
            .footer-inner { min-height:62px; gap:8px; }
        }
        @media (prefers-reduced-motion:reduce) {
            *, *::before, *::after { scroll-behavior:auto !important; transition-duration:.01ms !important; }
        }
    </style>
</head>
<body>
    <header class="navbar">
        <nav class="nav-inner">
            <a href="/" class="brand">
                <img class="brand-logo" src="{{ asset('Logo-IAT.svg') }}" alt="Logo Indonesia Air Transport">
                <span class="brand-copy"><strong>Portal IAT</strong><small>INDONESIA AIR TRANSPORT</small></span>
            </a>
            <div class="menu" id="menu">
                <a href="#top" class="active">HOME</a>
                <a href="#operation-access">OPERATION ACCESS</a>
                <a href="{{ route('tkc.biodata') }}" target="_blank" rel="noopener">TECHNICAL KNOWLEDGE CHECK</a>
                <a href="#contact">CONTACT</a>
            </div>
            <div class="nav-right">
                <a class="signin" href="/login">Sign In <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                <button class="toggle" type="button" aria-label="Menu" aria-expanded="false"><i class="fa-solid fa-bars"></i></button>
            </div>
        </nav>
    </header>

    <section class="hero" id="top">
        <div class="hero-copy">
            <h1>Portal IAT</h1>
            <p>Your internal workspace for flight information, clearances, flight tracking, and everyday operations.</p>
            <a class="hero-signin" href="/login">Enter workspace <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="hero-clock" aria-label="Local operations time in Indonesia">
            <span class="clock-label"><span class="clock-live"></span> LOCAL OPERATIONS TIME</span>
            <strong id="clock">--:--</strong>
            <span id="clock-date">Jakarta, Indonesia</span>
            <small class="clock-zone">WESTERN INDONESIA TIME · UTC+7</small>
        </div>
    </section>

    <main id="operation-access">
        @foreach ($sections as $title => $items)
            <section class="service-section">
                <header class="section-heading">
                    <h2>{{ $title }}</h2>
                </header>
                <div class="grid">
                    @foreach ($items as $item)
                        <a
                            href="{{ $item[2] ?? '/login' }}"
                            class="tile"
                            @if ($item[3] ?? false) target="_blank" rel="noopener" @endif
                        >
                            <span class="circle"><i class="fa-solid {{ $item[1] }}" aria-hidden="true"></i></span>
                            <span>{{ $item[0] }}</span>
                            <span class="tile-arrow"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </main>

    <footer id="contact">
        <div class="footer-inner">
            <strong>Portal IAT</strong>
            <span>&copy; {{ date('Y') }} Indonesia Air Transport</span>
            <a href="/login">Sign In</a>
        </div>
    </footer>

    <script>
        const clock = document.getElementById('clock');
        function tick() {
            const now = new Date();
            const options = { timeZone: 'Asia/Jakarta' };
            const date = now.toLocaleDateString('en-GB', { ...options, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            const time = now.toLocaleTimeString('en-GB', { ...options, hour: '2-digit', minute: '2-digit' });
            clock.textContent = time;
            document.getElementById('clock-date').textContent = date;
        }
        tick();
        setInterval(tick, 15000);

        const toggle = document.querySelector('.toggle');
        toggle.addEventListener('click', () => {
            const open = document.getElementById('menu').classList.toggle('open');
            toggle.setAttribute('aria-expanded', open);
        });
    </script>
</body>
</html>