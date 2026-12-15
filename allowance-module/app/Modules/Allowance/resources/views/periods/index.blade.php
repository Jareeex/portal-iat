@extends(config('allowance.layout'))

@section(config('allowance.section'))
@php $r = config('allowance.route.name'); $rp = fn ($v) => 'Rp '.number_format((float) $v, 0, ',', '.'); @endphp
<div class="allowance-wrap">
    <h1>Uang Makan &amp; Transport</h1>
    <p><a href="{{ route($r.'rates.index') }}">&rarr; Master tarif</a></p>
    @if (session('status')) <p>{{ session('status') }}</p> @endif
    @if ($errors->any()) <ul>@foreach ($errors->all() as $err) <li>{{ $err }}</li> @endforeach</ul> @endif

    <form method="POST" action="{{ route($r.'periods.store') }}" style="margin-bottom:1rem">
        @csrf
        <select name="month">
            @foreach (range(1, 12) as $m)
                <option value="{{ $m }}" @selected($m === now()->month)>{{ \Carbon\Carbon::create(null, $m, 1)->locale('id')->translatedFormat('F') }}</option>
            @endforeach
        </select>
        <input type="number" name="year" value="{{ now()->year }}" style="width:6rem" required>
        <button type="submit">Hitung periode</button>
    </form>

    <table border="1" cellpadding="6" cellspacing="0" width="100%">
        <thead><tr><th>Periode</th><th>Karyawan</th><th>Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($periods as $p)
            <tr>
                <td>{{ $p->label }}</td>
                <td>{{ $p->items_count }}</td>
                <td align="right">{{ $rp($p->items_sum_total) }}</td>
                <td>{{ $p->isFinal() ? 'Final' : 'Draft' }}</td>
                <td><a href="{{ route($r.'periods.show', $p) }}">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="5">Belum ada periode.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
