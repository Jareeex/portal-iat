@extends('layouts.app')
@section('title', 'Select Package')
@section('content')
<div class="wrap"><div class="sheet">
  <h1>TECHNICAL KNOWLEDGE CHECK</h1>
  <p class="sub">TKC – EC155 B1 &middot; Select a question package to begin</p>

  <div class="meta">
    {{ $biodata['full_name'] }} &middot; License No. {{ $biodata['license_no'] }} &middot; {{ $biodata['position'] }}
    &nbsp;<a href="{{ route('tkc.biodata') }}">Edit</a>
  </div>

  <form method="POST" action="{{ route('tkc.start') }}" id="f">
    @csrf
    @php $packagesByCode = $packages->keyBy('code'); @endphp
    @foreach (range(0, 5) as $number)
      @php
        $code = str_pad((string) $number, 2, '0', STR_PAD_LEFT);
        $p = $packagesByCode->get($code);
        $ready = $p && $p->is_active && $p->questions_count > 0;
      @endphp
      <label class="pkg {{ $ready ? '' : 'off' }}">
        <input type="radio" name="package_id" value="{{ $p?->id }}" @disabled(!$ready) required>
        <b>Technical Knowledge Check EC 155 B1 {{ $code }}{{ $ready ? '' : ' #' }}</b>
        <small>{{ $ready ? $p->questions_count.' questions' : '#' }}</small>
      </label>
    @endforeach
    @error('package_id')<div class="err">{{ $message }}</div>@enderror

    <p style="margin-top:22px"><button class="btn" type="submit">Start Test</button></p>
  </form>
</div></div>
@endsection
