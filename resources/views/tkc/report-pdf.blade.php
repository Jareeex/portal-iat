<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Hasil Pengisian Soal TKC</title>
    <style>
        @page { margin: 30px 36px; }
        body { color: #1c2733; font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        .heading { border-bottom: 2px solid #1b3f6e; margin-bottom: 18px; padding-bottom: 12px; text-align: center; }
        .heading img { height: 48px; margin-bottom: 8px; }
        .heading h1 { color: #1b3f6e; font-size: 17px; margin: 0 0 4px; }
        .heading p { color: #566; margin: 0; }
        h2 { color: #1b3f6e; font-size: 12px; margin: 20px 0 8px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #b6c3d1; padding: 8px; text-align: left; }
        th { background: #e9f0f7; width: 32%; }
        .result { font-size: 14px; font-weight: bold; }
        .pass { color: #187347; }
        .fail { color: #b30937; }
        .signature { height: 70px; max-width: 220px; }
        .question { border-bottom: 1px solid #d5dde5; page-break-inside: avoid; padding: 8px 0; }
        .question p { margin: 4px 0; }
        .answer-wrong { color: #b30937; font-weight: bold; }
        .answer-correction { color: #187347; font-weight: bold; }
        .footer { border-top: 1px solid #b6c3d1; color: #566; font-size: 9px; margin-top: 28px; padding-top: 8px; }
    </style>
</head>
<body>
    <header class="heading">
        <img src="{{ public_path('Logo-IAT.svg') }}" alt="Logo Indonesia Air Transport">
        <h1>FORMULIR HASIL PENGISIAN SOAL</h1>
        <p>TECHNICAL KNOWLEDGE CHECK - EC155 B1 / PAKET {{ $attempt->package->code }}</p>
    </header>

    <h2>A. Data Personel</h2>
    <table>
        <tr><th>Nama Lengkap</th><td>{{ $attempt->full_name }}</td></tr>
        <tr><th>No. Licence</th><td>{{ $attempt->license_no }}</td></tr>
        <tr><th>Position</th><td>{{ $attempt->position }}</td></tr>
    </table>

    <h2>B. Hasil Test</h2>
    <table>
        <tr><th>Waktu Pengumpulan</th><td>{{ $attempt->submitted_at->format('d/m/Y H:i') }}</td></tr>
        <tr><th>Skor</th><td>{{ $attempt->correct_count }} / {{ $attempt->total_questions }} benar ({{ rtrim(rtrim(number_format($attempt->score, 2), '0'), '.') }}%)</td></tr>
        <tr><th>Batas Lulus</th><td>{{ rtrim(rtrim(number_format($passPercent, 2), '0'), '.') }}%</td></tr>
        <tr>
            <th>Hasil</th>
            <td class="result {{ $attempt->result === 'PASS' ? 'pass' : 'fail' }}">{{ $attempt->result }}</td>
        </tr>
    </table>

    <h2>C. Pengesahan Instructor</h2>
    <table>
        <tr><th>Tanda Tangan</th><td><img class="signature" src="{{ $attempt->instructor_signature }}" alt="Tanda tangan instructor"></td></tr>
        <tr><th>Nama Instructor</th><td>{{ $attempt->instructor_name }}</td></tr>
        <tr><th>No. LOA Instructor</th><td>{{ $attempt->instructor_loa }}</td></tr>
    </table>

    <h2>D. Rincian Soal dan Jawaban</h2>
    @foreach ($questions as $question)
        @php
            $selected = $attempt->answers[$question->number] ?? null;
            $options = $question->options();
            $hasAnswer = isset($options[$selected]);
            $isWrong = $hasAnswer && $selected !== $question->correct;
        @endphp
        <div class="question">
            <p><strong>{{ str_pad($question->number, 2, '0', STR_PAD_LEFT) }}. {{ $question->text }}</strong></p>
            @if ($hasAnswer)
                <p class="{{ $isWrong ? 'answer-wrong' : '' }}"><strong>Answer:</strong> {{ strtoupper($selected) }}. {{ $options[$selected] }}</p>
                @if ($isWrong)
                    <p class="answer-correction"><strong>Correct answer:</strong> {{ strtoupper($question->correct) }}. {{ $options[$question->correct] }}</p>
                @endif
            @else
                <p><strong>Answer:</strong> Tidak dijawab</p>
            @endif
        </div>
    @endforeach

    <div class="footer">Dokumen ini digunakan sebagai bukti pencatatan hasil TKC untuk helikopter EC155 B1. INDONESIA AIR | TKC EC155 B1</div>
</body>
</html>
