@extends(config('allowance.layout'))

@section(config('allowance.section'))
@php $r = config('allowance.route.name'); @endphp
<div class="allowance-wrap">
    <h1>Master Tarif Uang Makan &amp; Transport</h1>
    <p><a href="{{ route($r.'periods.index') }}">&rarr; Perhitungan per periode</a></p>
    @if (session('status')) <p>{{ session('status') }}</p> @endif
    @if ($errors->any()) <ul>@foreach ($errors->all() as $err) <li>{{ $err }}</li> @endforeach</ul> @endif

    <p><small>Tarif per HARI HADIR. Yang dipakai adalah tarif dengan tanggal berlaku terbaru sebelum akhir periode.
       Tarif khusus karyawan menimpa tarif default.</small></p>

    @foreach ($rates as $rt)
        <form method="POST" action="{{ route($r.'rates.update', $rt) }}" style="display:inline">
            @csrf @method('PUT')
            <select name="employee_id">
                <option value="">Semua karyawan (default)</option>
                @foreach ($employees as $e)
                    <option value="{{ $e->id }}" @selected($rt->employee_id === $e->id)>{{ $e->user?->name }} {{ $e->employee_number ? '('.$e->employee_number.')' : '' }}</option>
                @endforeach
            </select>
            Makan <input type="number" step="any" min="0" name="meal_rate" value="{{ (float) $rt->meal_rate }}" style="width:8rem" required>
            Transport <input type="number" step="any" min="0" name="transport_rate" value="{{ (float) $rt->transport_rate }}" style="width:8rem" required>
            Berlaku <input type="date" name="effective_from" value="{{ $rt->effective_from->toDateString() }}" required>
            <input name="notes" value="{{ $rt->notes }}" placeholder="Catatan">
            <button type="submit">Simpan</button>
        </form>
        <form method="POST" action="{{ route($r.'rates.destroy', $rt) }}" style="display:inline" onsubmit="return confirm('Hapus tarif ini?')">
            @csrf @method('DELETE') <button type="submit">Hapus</button>
        </form>
        <hr>
    @endforeach

    <h3>Tambah tarif</h3>
    <form method="POST" action="{{ route($r.'rates.store') }}">
        @csrf
        <select name="employee_id">
            <option value="">Semua karyawan (default)</option>
            @foreach ($employees as $e)
                <option value="{{ $e->id }}">{{ $e->user?->name }} {{ $e->employee_number ? '('.$e->employee_number.')' : '' }}</option>
            @endforeach
        </select>
        Makan <input type="number" step="any" min="0" name="meal_rate" style="width:8rem" required>
        Transport <input type="number" step="any" min="0" name="transport_rate" style="width:8rem" required>
        Berlaku <input type="date" name="effective_from" value="{{ now()->startOfMonth()->toDateString() }}" required>
        <input name="notes" placeholder="Catatan">
        <button type="submit">Tambah</button>
    </form>
</div>
@endsection
