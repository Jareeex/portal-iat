@extends('layouts.app')
@section('title', 'Pilih Paket')
@section('content')
<div class="wrap"><div class="sheet">
  <h1>TECHNICAL KNOWLEDGE CHECK</h1>
  <p class="sub">TKC – EC155 B1 &middot; Pilih paket soal untuk memulai</p>

  <div class="meta">
    {{ $biodata['full_name'] }} &middot; Lic. {{ $biodata['license_no'] }} &middot; {{ $biodata['position'] }}
    &nbsp;<a href="{{ route('tkc.biodata') }}">ubah</a>
  </div>

  <form method="POST" action="{{ route('tkc.start') }}" id="f">
    @csrf
    @php $packagesByCode = $packages->keyBy('code'); @endphp
    @foreach (range(0, 5) as $number)
      @php
        $code = str_pad((string) $number, 2, '0', STR_PAD_LEFT);
        $p = $packagesByCode->get($code);
        $ready = $code === '01' && $p && $p->is_active && $p->questions_count > 0;
      @endphp
      <label class="pkg {{ $ready ? '' : 'off' }}">
        <input type="radio" name="package_id" value="{{ $p?->id }}" @disabled(!$ready) required>
        <b>Technical Knowledge Check EC 155 B1 {{ $code }}{{ $ready ? '' : ' #' }}</b>
        <small>{{ $ready ? $p->questions_count.' soal' : '#' }}</small>
      </label>
    @endforeach
    @error('package_id')<div class="err">{{ $message }}</div>@enderror

    <p style="margin-top:22px"><button class="btn" type="submit">Mulai Test</button></p>
  </form>
</div></div>
@endsection
