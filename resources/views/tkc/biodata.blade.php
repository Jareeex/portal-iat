@extends('layouts.app')
@section('title', 'Personnel Data')
@section('content')
<div class="wrap"><div class="sheet">
  <h1>TECHNICAL KNOWLEDGE CHECK</h1>
  <p class="sub">TKC – EC155 B1 &middot; Step 1 of 2: Personnel Data</p>

  <form method="POST" action="{{ route('tkc.biodata.store') }}">
    @csrf
    <label class="f" for="full_name">1. Full Name</label>
    <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}" autofocus required>
    @error('full_name')<div class="err">{{ $message }}</div>@enderror

    <label class="f" for="license_no">2. License Number</label>
    <input type="text" id="license_no" name="license_no" value="{{ old('license_no') }}" required>
    @error('license_no')<div class="err">{{ $message }}</div>@enderror

    <label class="f">3. Position</label>
    <div class="choices">
      @foreach ($positions as $p)
        <label><input type="radio" name="position" value="{{ $p }}" @checked(old('position') === $p) required> {{ $p }}</label>
      @endforeach
    </div>
    @error('position')<div class="err">{{ $message }}</div>@enderror

    <p style="margin-top:26px"><button class="btn" type="submit">Continue to package selection &rarr;</button></p>
  </form>
</div></div>
@endsection
