<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fuel Weight Converter | Portal IAT</title>
    <link rel="icon" href="/logo-only.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root { --ink:#142c3e; --navy:#0c2c45; --blue:#1f497a; --red:#b30937; --muted:#637583; --line:#d8e1e7; }
        * { box-sizing:border-box; margin:0; padding:0; }
        body { min-height:100vh; background:linear-gradient(180deg,#f7f9fa 0%,#edf2f5 100%); color:var(--ink); font-family:"DM Sans",sans-serif; }
        a { color:inherit; text-decoration:none; }
        a:focus-visible, button:focus-visible, input:focus-visible { outline:3px solid #e25868; outline-offset:3px; }
        .navbar { position:sticky; top:0; z-index:2; background:rgba(255,255,255,.96); border-bottom:1px solid var(--line); backdrop-filter:blur(14px); }
        .nav-inner { display:flex; max-width:1280px; min-height:78px; align-items:center; justify-content:space-between; gap:20px; margin:auto; padding:0 28px; }
        .brand { display:flex; align-items:center; gap:12px; }
        .brand-logo { display:block; width:80px; height:42px; object-fit:contain; }
        .brand-copy strong { display:block; color:var(--ink); font-family:"Barlow Condensed",sans-serif; font-size:23px; line-height:1; }
        .brand-copy small { display:block; margin-top:5px; color:var(--muted); font-size:9px; font-weight:700; letter-spacing:.12em; }
        .nav-actions { display:flex; align-items:center; gap:26px; }
        .home-link { color:#526574; font-size:11px; font-weight:700; letter-spacing:.08em; }
        .home-link:hover { color:var(--blue); }
        .signin { display:inline-flex; min-height:42px; align-items:center; justify-content:center; gap:10px; padding:0 16px; border-radius:5px; background:var(--red); color:#fff; font-size:12px; font-weight:700; transition:background 160ms ease,transform 160ms ease; }
        .signin:hover { transform:translateY(-1px); background:#8d082d; }
        .hero { position:relative; isolation:isolate; display:grid; min-height:260px; align-items:center; padding:48px max(28px,calc((100vw - 1224px)/2)); overflow:hidden; background:linear-gradient(115deg,#0c2c45 0%,#164260 62%,#0d304b 100%); }
        .hero::before { content:""; position:absolute; z-index:-1; top:60%; right:-4%; width:44%; border-top:1px dashed rgba(178,218,231,.42); transform:rotate(-29deg); pointer-events:none; }
        .hero-copy { max-width:720px; }
        .eyebrow { color:#55c5cc; font-size:10px; font-weight:700; letter-spacing:.16em; }
        h1 { margin:13px 0 10px; color:#fff; font-family:"Barlow Condensed",sans-serif; font-size:54px; font-weight:600; line-height:1; }
        .hero-copy p { color:#c7d7e0; font-size:14px; line-height:1.75; }
        main { max-width:1280px; margin:auto; padding:8px 28px 56px; }
        .tool-section { padding:34px 0 26px; border-bottom:1px solid var(--line); }
        .section-heading { display:flex; align-items:center; gap:14px; margin-bottom:12px; }
        .section-heading::before { content:""; width:4px; height:29px; flex:none; background:var(--red); }
        h2 { color:var(--ink); font-family:"Barlow Condensed",sans-serif; font-size:34px; font-weight:600; line-height:1.1; }
        .section-note { margin:0 0 22px 18px; color:var(--muted); font-size:12px; line-height:1.6; }
        .converter { max-width:820px; }
        .unit-row { display:grid; min-height:70px; grid-template-columns:minmax(120px, .34fr) minmax(0, 1fr); align-items:center; gap:24px; border-bottom:1px solid #e3e9ed; }
        .unit-row:last-child { border-bottom:0; }
        .unit-row label { color:#526574; font-size:11px; font-weight:700; letter-spacing:.08em; }
        .stepper { display:grid; min-height:44px; grid-template-columns:42px minmax(0,1fr) 42px; overflow:hidden; border:1px solid var(--line); border-radius:4px; background:#fff; }
        .step-button { display:grid; place-items:center; border:0; background:#e3edf2; color:var(--blue); cursor:pointer; font-size:13px; transition:background 140ms ease,color 140ms ease; }
        .step-button:hover { background:var(--blue); color:#fff; }
        .step-input { width:100%; min-width:0; border:0; background:#fff; color:var(--ink); font:600 14px "DM Sans",sans-serif; text-align:center; }
        .step-input:focus { outline-offset:-3px; }
        footer { padding:0 28px; background:#091f32; color:#b6c7d1; }
        .footer-inner { display:flex; max-width:1280px; min-height:68px; align-items:center; justify-content:space-between; gap:16px; margin:auto; font-size:11px; }
        footer strong { color:#fff; font-family:"Barlow Condensed",sans-serif; font-size:19px; }
        @media (max-width:700px) {
            .nav-inner { min-height:68px; gap:12px; padding:0 16px; }
            .brand { gap:8px; }
            .brand-logo { width:58px; height:34px; }
            .brand-copy strong { font-size:20px; }
            .brand-copy small { font-size:7px; }
            .nav-actions { gap:14px; }
            .signin { min-height:38px; padding:0 11px; font-size:11px; }
            .hero { min-height:220px; padding:38px 20px; }
            h1 { font-size:44px; }
            main { padding:0 20px 36px; }
            .tool-section { padding:26px 0 18px; }
            h2 { font-size:29px; }
            .unit-row { grid-template-columns:1fr; gap:8px; padding:13px 0; }
            .section-note { margin-left:18px; }
            .footer-inner { min-height:62px; gap:8px; }
        }
        @media (prefers-reduced-motion:reduce) { *, *::before, *::after { transition-duration:.01ms !important; } }
    </style>
</head>
<body>
    <header class="navbar">
        <nav class="nav-inner" aria-label="Main navigation">
            <a href="/" class="brand">
                <img class="brand-logo" src="{{ asset('logo-only.svg') }}" alt="Logo Indonesia Air Transport">
                <span class="brand-copy"><strong>Portal IAT</strong><small>INDONESIA AIR TRANSPORT</small></span>
            </a>
            <div class="nav-actions">
                <a class="home-link" href="/">HOME</a>
                <a class="signin" href="/login">Sign In <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </div>
        </nav>
    </header>

    <section class="hero">
        <div class="hero-copy">
            <span class="eyebrow">OPERATIONS TOOLS</span>
            <h1>Fuel Weight Converter</h1>
            <p>Jet A-1 Avtur conversions using a reference density of 0.8 kg/L.</p>
        </div>
    </section>

    <main>
        <section class="tool-section" aria-labelledby="converter-title">
            <header class="section-heading"><h2 id="converter-title">Fuel Conversion</h2></header>
            <p class="section-note">Enter a value in any unit. The other units update automatically.</p>
            <div class="converter">
                <div class="unit-row" data-unit="litres">
                    <label for="litres">LITRES</label>
                    <div class="stepper">
                        <button class="step-button" type="button" data-step="-1" aria-label="Decrease litres"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
                        <input class="step-input" id="litres" type="number" min="0" step="any" inputmode="decimal" value="1">
                        <button class="step-button" type="button" data-step="1" aria-label="Increase litres"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                    </div>
                </div>
                <div class="unit-row" data-unit="lbs">
                    <label for="lbs">LBS</label>
                    <div class="stepper">
                        <button class="step-button" type="button" data-step="-1" aria-label="Decrease pounds"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
                        <input class="step-input" id="lbs" type="number" min="0" step="any" inputmode="decimal" value="1.76">
                        <button class="step-button" type="button" data-step="1" aria-label="Increase pounds"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                    </div>
                </div>
                <div class="unit-row" data-unit="kgs">
                    <label for="kgs">KGS</label>
                    <div class="stepper">
                        <button class="step-button" type="button" data-step="-1" aria-label="Decrease kilograms"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
                        <input class="step-input" id="kgs" type="number" min="0" step="any" inputmode="decimal" value="0.8">
                        <button class="step-button" type="button" data-step="1" aria-label="Increase kilograms"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                    </div>
                </div>
                <div class="unit-row" data-unit="us-gals">
                    <label for="us-gals">US GALS</label>
                    <div class="stepper">
                        <button class="step-button" type="button" data-step="-1" aria-label="Decrease US gallons"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
                        <input class="step-input" id="us-gals" type="number" min="0" step="any" inputmode="decimal" value="0.26">
                        <button class="step-button" type="button" data-step="1" aria-label="Increase US gallons"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                    </div>
                </div>
                <div class="unit-row" data-unit="imp-gals">
                    <label for="imp-gals">IMP' GALS</label>
                    <div class="stepper">
                        <button class="step-button" type="button" data-step="-1" aria-label="Decrease imperial gallons"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
                        <input class="step-input" id="imp-gals" type="number" min="0" step="any" inputmode="decimal" value="0.22">
                        <button class="step-button" type="button" data-step="1" aria-label="Increase imperial gallons"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer><div class="footer-inner"><strong>Portal IAT</strong><span>&copy; {{ date('Y') }} Indonesia Air Transport</span></div></footer>

    <script>
        const units = [
            { id: 'litres', perLitre: 1 },
            { id: 'lbs', perLitre: 0.8 * 2.20462262185 },
            { id: 'kgs', perLitre: 0.8 },
            { id: 'us-gals', perLitre: 1 / 3.785411784 },
            { id: 'imp-gals', perLitre: 1 / 4.54609 },
        ];

        function formatValue(value) {
            return Number(value.toFixed(2)).toString();
        }

        function updateFrom(unit) {
            const input = document.getElementById(unit.id);
            if (input.value === '') {
                units.forEach(({ id }) => { document.getElementById(id).value = ''; });
                return;
            }

            const enteredValue = Number(input.value);
            if (!Number.isFinite(enteredValue) || enteredValue < 0) return;
            const litres = enteredValue / unit.perLitre;

            units.forEach(({ id, perLitre }) => {
                document.getElementById(id).value = formatValue(litres * perLitre);
            });
        }

        units.forEach((unit) => {
            const input = document.getElementById(unit.id);
            input.addEventListener('input', () => updateFrom(unit));
            input.closest('.stepper').querySelectorAll('[data-step]').forEach((button) => {
                button.addEventListener('click', () => {
                    const value = Number(input.value) || 0;
                    input.value = Math.max(0, value + Number(button.dataset.step)).toString();
                    updateFrom(unit);
                });
            });
        });
    </script>
</body>
</html>
