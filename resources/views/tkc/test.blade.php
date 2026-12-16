@extends('layouts.app')
@section('title', 'Paket '.$attempt->package->code)
@section('content')
<div class="bar">
  <span>{{ $attempt->full_name }} &middot; Package {{ $attempt->package->code }}</span>
  <span>Answered: <b id="done">0</b> / {{ $questions->count() }}</span>
</div>
<div class="wrap"><div class="sheet">
  <h1>TECHNICAL KNOWLEDGE CHECK</h1>
  <p class="sub">{{ $attempt->package->name }}</p>

  <form method="POST" action="{{ route('tkc.submit', $attempt->token) }}" id="f">
    @csrf
    @foreach ($questions as $q)
      <div class="q">
        <p>{{ str_pad($q->number, 2, '0', STR_PAD_LEFT) }}. {{ $q->text }}</p>
        @foreach ($q->options() as $key => $label)
          <label>
            <input type="radio" name="answers[{{ $q->number }}]" value="{{ $key }}">
            <span>{{ $key }}. {{ $label }}</span>
          </label>
        @endforeach
      </div>
    @endforeach

    <p style="margin-top:24px"><button class="btn" type="submit">Submit Answers</button></p>
  </form>
</div></div>

<script>
const total = {{ $questions->count() }};
const form = document.getElementById('f');
const done = document.getElementById('done');
const count = () => done.textContent = new Set([...form.querySelectorAll('input:checked')].map(i => i.name)).size;
form.addEventListener('change', count);
form.addEventListener('submit', e => {
  const left = total - Number(done.textContent);
  const msg = left > 0
    ? left + ' questions are unanswered. Submit anyway? Answers cannot be changed after submission.'
    : 'Submit your answers now? They cannot be changed after submission.';
  if (!confirm(msg)) e.preventDefault();
});
</script>
@endsection
