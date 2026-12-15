@extends(config('allowance.layout'))

@section(config('allowance.section'))
@php $rp = fn ($v) => 'Rp '.number_format((float) $v, 0, ',', '.'); @endphp
<div class="allowance-wrap">
    <h1>Uang Makan &amp; Transport Saya</h1>
    <table border="1" cellpadding="6" cellspacing="0" width="100%">
        <thead><tr><th>Periode</th><th>Hari Hadir</th><th>Uang Makan</th><th>Uang Transport</th><th>Total</th></tr></thead>
        <tbody>
        @forelse ($items as $i)
            <tr>
                <td>{{ $i->period->label }}</td>
                <td align="center">{{ $i->attendance_days }}</td>
                <td align="right">{{ $rp($i->meal_total) }} <small>({{ $rp($i->meal_rate) }}/hari)</small></td>
                <td align="right">{{ $rp($i->transport_total) }} <small>({{ $rp($i->transport_rate) }}/hari)</small></td>
                <td align="right"><strong>{{ $rp($i->total) }}</strong></td>
            </tr>
        @empty
            <tr><td colspan="5">Belum ada periode yang difinalisasi.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
