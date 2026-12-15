<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'TKC EC155 B1') | Indonesia Air</title>
<link rel="icon" href="{{ asset('logo-only.svg') }}" type="image/svg+xml">
<style>
:root{--navy:#1b3f6e;--blue:#1d6fa5;--red:#c0123c;--line:#b6c3d1;--soft:#e9f0f7;--text:#1c2733;--bg:#f4f6f9}
*{box-sizing:border-box}
body{margin:0;font-family:Arial,Helvetica,sans-serif;color:var(--text);background:var(--bg);line-height:1.45}
.wrap{max-width:820px;margin:0 auto;padding:24px 16px 64px}
.sheet{background:#fff;border-top:3px solid var(--navy);padding:28px 32px;box-shadow:0 1px 6px rgba(0,0,0,.08)}
.brand{text-align:center;margin:20px auto 0}
.brand img{display:block;width:150px;height:56px;object-fit:contain;margin:auto}
h1{font-size:20px;text-align:center;color:var(--navy);margin:12px 0 2px}
.sub{text-align:center;font-size:13px;color:#566;margin:0 0 22px}
h2{font-size:14px;color:var(--navy);margin:22px 0 10px;text-transform:uppercase}
label.f{display:block;font-weight:700;font-size:14px;margin:14px 0 4px}
input[type=text]{width:100%;padding:10px 12px;border:1px solid var(--line);border-radius:4px;font-size:15px}
.err{color:#b00020;font-size:13px;margin-top:4px}
.choices{display:flex;gap:18px;flex-wrap:wrap;margin-top:6px}
.choices label{display:flex;gap:6px;align-items:center;font-size:15px}
.btn{display:inline-block;background:var(--navy);color:#fff;border:0;border-radius:4px;padding:11px 22px;font-size:15px;cursor:pointer;text-decoration:none}
.btn.alt{background:#fff;color:var(--navy);border:1px solid var(--navy)}
.btn:disabled{opacity:.5;cursor:not-allowed}
.pkg{display:flex;gap:10px;align-items:center;border:1px solid var(--line);border-radius:6px;padding:12px 14px;margin:8px 0;cursor:pointer}
.pkg.off{opacity:.5;cursor:not-allowed;background:#f3f3f3}
.pkg small{color:#667;margin-left:auto}
.q{border-bottom:1px solid #e3e8ee;padding:14px 0}
.q p{margin:0 0 8px;font-weight:700}
.q label{display:flex;gap:8px;padding:5px 6px;border-radius:4px;cursor:pointer;font-size:15px}
.q label:hover{background:var(--soft)}
.bar{position:sticky;top:0;background:#fff;border-bottom:1px solid var(--line);padding:10px 16px;display:flex;justify-content:space-between;font-size:14px;z-index:5}
.meta{font-size:13px;color:#566;background:var(--soft);padding:8px 12px;border-radius:4px;margin-bottom:10px}
.row{display:flex;gap:12px;align-items:baseline;border-bottom:1px solid var(--line);padding:9px 0}
.row b{width:150px;flex:none;font-size:14px}
.box{background:var(--soft);border:1px solid var(--line);display:flex;justify-content:space-between;gap:16px;padding:18px;flex-wrap:wrap;font-size:15px}
.cb{display:inline-block;width:14px;height:14px;border:1px solid #333;vertical-align:-2px;margin-right:6px;text-align:center;line-height:12px;font-size:12px}
.cb.on{background:#222;color:#fff}
.sigpad{border:1px dashed var(--line);border-radius:4px;touch-action:none;background:#fff;width:100%;height:160px;display:block}
.ok{background:#e6f6ea;border:1px solid #9fd3ac;padding:10px 12px;border-radius:4px;margin-bottom:12px;font-size:14px}
.foot{font-size:12px;color:#555;margin-top:26px;border-top:1px solid var(--line);padding-top:10px;display:flex;justify-content:space-between}
@media print{body{background:#fff}.noprint,.bar{display:none!important}.sheet{box-shadow:none}}
</style>
</head>
<body>
<div class="brand"><img src="{{ asset('Logo-IAT.svg') }}" alt="Logo Indonesia Air Transport"></div>
@yield('content')
</body>
</html>
