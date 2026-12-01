<!doctype html>
<html lang="id">
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
  <div style="max-width:680px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:6px;padding:24px;">
    <h2 style="margin:0 0 4px;font-size:18px;">IT Subscription – pengingat masa berlaku</h2>
    <p style="margin:0 0 16px;color:#475569;font-size:14px;">Subscription berikut perlu diperhatikan / diperpanjang.</p>

    @foreach (['expired', 'd7', 'd14', 'd30'] as $stage)
      @if (!empty($groups[$stage]))
        <h3 style="margin:20px 0 6px;font-size:14px;color:{{ $stage === 'expired' ? '#b91c1c' : ($stage === 'd30' ? '#475569' : '#b45309') }};">
          {{ $labels[$stage] }} ({{ count($groups[$stage]) }})
        </h3>
        <table cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;font-size:13px;">
          <tr style="background:#5b8bab;color:#ffffff;text-align:left;">
            <th style="padding:6px 8px;">Type</th><th style="padding:6px 8px;">Project</th>
            <th style="padding:6px 8px;">Vendor</th><th style="padding:6px 8px;">End Date</th><th style="padding:6px 8px;">Sisa</th>
          </tr>
          @foreach ($groups[$stage] as $r)
            <tr style="border-bottom:1px solid #e2e8f0;">
              <td style="padding:6px 8px;">{{ $r['type'] }}</td>
              <td style="padding:6px 8px;">{{ $r['project'] }}</td>
              <td style="padding:6px 8px;">{{ $r['vendor'] }}</td>
              <td style="padding:6px 8px;white-space:nowrap;">{{ $r['end_date'] }}</td>
              <td style="padding:6px 8px;white-space:nowrap;">
                {{ $r['days'] < 0 ? 'lewat ' . abs($r['days']) . ' hari' : $r['days'] . ' hari' }}
              </td>
            </tr>
          @endforeach
        </table>
      @endif
    @endforeach

    <p style="margin:24px 0 0;"><a href="{{ $url }}" style="display:inline-block;background:#0f172a;color:#ffffff;text-decoration:none;padding:8px 16px;border-radius:4px;font-size:14px;">Buka IT Subscription</a></p>
    <p style="margin:16px 0 0;color:#94a3b8;font-size:12px;">Email otomatis. Setelah diperpanjang, gunakan tombol Renew di aplikasi agar pengingat berikutnya mengikuti End Date yang baru.</p>
  </div>
</body>
</html>
