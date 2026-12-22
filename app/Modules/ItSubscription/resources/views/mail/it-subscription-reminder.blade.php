<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>IT Subscription Reminder</title>
</head>
<body style="margin:0;padding:12px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:680px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:8px;">
    <tr>
      <td style="padding:20px 16px 8px;">
        <h2 style="margin:0 0 6px;font-size:20px;line-height:1.25;">IT Subscription – pengingat masa berlaku</h2>
        <p style="margin:0;color:#475569;font-size:14px;line-height:1.5;">Subscription berikut perlu diperhatikan atau diperpanjang.</p>
      </td>
    </tr>

    @foreach (['expired', 'd7', 'd14', 'd30'] as $stage)
      @if (!empty($groups[$stage]))
        <tr>
          <td style="padding:12px 16px 4px;">
            <h3 style="margin:0;font-size:14px;line-height:1.4;color:{{ $stage === 'expired' ? '#b91c1c' : ($stage === 'd30' ? '#475569' : '#b45309') }};">
              {{ $labels[$stage] }} ({{ count($groups[$stage]) }})
            </h3>
          </td>
        </tr>

        @foreach ($groups[$stage] as $r)
          <tr>
            <td style="padding:6px 16px 10px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #dbe4ec;border-left:4px solid {{ $stage === 'expired' ? '#dc2626' : ($stage === 'd30' ? '#64748b' : '#d97706') }};border-radius:6px;font-size:14px;">
                <tr>
                  <td style="padding:12px 12px 8px;border-bottom:1px solid #eef2f6;">
                    <strong style="display:block;font-size:16px;line-height:1.35;">{{ $r['project'] }}</strong>
                    <span style="display:block;margin-top:3px;color:#64748b;font-size:13px;">{{ $r['type'] }}</span>
                  </td>
                </tr>
                <tr>
                  <td style="padding:8px 12px 2px;color:#64748b;font-size:12px;">Vendor</td>
                </tr>
                <tr>
                  <td style="padding:0 12px 8px;font-size:14px;font-weight:bold;">{{ $r['vendor'] }}</td>
                </tr>
                <tr>
                  <td style="padding:8px 12px;background:#f8fafc;border-top:1px solid #eef2f6;font-size:13px;">
                    <strong>End Date:</strong> {{ $r['end_date'] }}
                    &nbsp;&nbsp;
                    <strong>Sisa:</strong>
                    {{ $r['days'] < 0 ? 'lewat ' . abs($r['days']) . ' hari' : $r['days'] . ' hari' }}
                  </td>
                </tr>
              </table>
            </td>
          </tr>
        @endforeach
      @endif
    @endforeach

    <tr>
      <td style="padding:14px 16px 20px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr>
            <td align="center" style="background:#0f172a;border-radius:6px;">
              <a href="{{ $url }}" style="display:block;padding:14px 16px;color:#ffffff;text-decoration:none;font-size:15px;font-weight:bold;">Buka IT Subscription</a>
            </td>
          </tr>
        </table>
        <p style="margin:14px 0 0;color:#94a3b8;font-size:12px;line-height:1.5;">Email otomatis. Setelah diperpanjang, gunakan tombol Renew di aplikasi agar pengingat berikutnya mengikuti End Date yang baru.</p>
      </td>
    </tr>
  </table>
</body>
</html>
