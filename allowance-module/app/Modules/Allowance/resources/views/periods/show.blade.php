@extends(config('allowance.layout'))

@section(config('allowance.section'))
@php $r = config('allowance.route.name'); $rp = fn ($v) => 'Rp '.number_format((float) $v, 0, ',', '.'); @endphp
<div class="allowance-wrap">
    <h1>Uang Makan &amp; Transport &mdash; {{ $period->label }}</h1>
    <p><a href="{{ route($r.'periods.index') }}">&larr; Semua periode</a></p>
    @if (session('status')) <p>{{ session('status') }}</p> @endif

    <p>
        Rentang absensi: {{ $start->format('d M Y') }} &ndash; {{ $end->format('d M Y') }} &middot;
        Status: <strong>{{ $period->isFinal() ? 'Final' : 'Draft' }}</strong>
        @if ($period->isFinal())
            (oleh {{ $period->finalizer?->name ?? '-' }}, {{ $period->finalized_at?->format('d M Y H:i') }})
        @endif
    </p>

    <p>
        @if (! $period->isFinal())
            <form method="POST" action="{{ route($r.'periods.calculate', $period) }}" style="display:inline">@csrf <button>Hitung ulang</button></form>
            <form method="POST" action="{{ route($r.'periods.finalize', $period) }}" style="display:inline" onsubmit="return confirm('Finalisasi? Angka akan dikunci.')">@csrf <button>Finalisasi</button></form>
            <form method="POST" action="{{ route($r.'periods.destroy', $period) }}" style="display:inline" onsubmit="return confirm('Hapus periode ini?')">@csrf @method('DELETE') <button>Hapus</button></form>
        @else
            <form method="POST" action="{{ route($r.'periods.reopen', $period) }}" style="display:inline" onsubmit="return confirm('Buka kembali jadi draft?')">@csrf <button>Buka kembali</button></form>
        @endif
        <a href="{{ route($r.'periods.export', $period) }}">Export CSV</a>
    </p>

    <table border="1" cellpadding="6" cellspacing="0" width="100%">
        <thead>
            <tr><th>NO</th><th>No. Pegawai</th><th>Nama</th><th>Departemen</th><th>Hari Hadir</th>
                <th>Tarif Makan</th><th>Uang Makan</th><th>Tarif Transport</th><th>Uang Transport</th><th>Total</th></tr>
        </thead>
        <tbody>
        @forelse ($items as $i)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $i->employee?->employee_number ?? '-' }}</td>
                <td>{{ $i->employee?->user?->name }}</td>
                <td>{{ $i->employee?->department ?? '-' }}</td>
                <td align="center">{{ $i->attendance_days }}</td>
                <td align="right">{{ $rp($i->meal_rate) }}</td>
                <td align="right">{{ $rp($i->meal_total) }}</td>
                <td align="right">{{ $rp($i->transport_rate) }}</td>
                <td align="right">{{ $rp($i->transport_total) }}</td>
                <td align="right"><strong>{{ $rp($i->total) }}</strong></td>
            </tr>
        @empty
            <tr><td colspan="10">Tidak ada data absensi pada rentang ini.</td></tr>
        @endforelse
        </tbody>
        @if ($items->isNotEmpty())
            <tfoot>
                <tr>
                    <th colspan="4" align="right">TOTAL</th>
                    <th>{{ $totals['days'] }}</th><th></th>
                    <th align="right">{{ $rp($totals['meal']) }}</th><th></th>
                    <th align="right">{{ $rp($totals['transport']) }}</th>
                    <th align="right">{{ $rp($totals['total']) }}</th>
                </tr>
            </tfoot>
        @endif
    </table>
</div>
@endsection
