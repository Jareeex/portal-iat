@extends('layouts.app')
@section('title', 'Tes Selesai')
@section('content')
<div class="wrap"><div class="sheet">
  <h1>TES BERHASIL DIKUMPULKAN</h1>
  <p class="sub">Hasil TKC EC155 B1 tersimpan. Silakan masuk ke portal untuk melihat hasil dan mengunduh PDF laporan jika akun Anda sudah diberi akses.</p>
  <p style="margin-top:24px;text-align:center">
    <a class="btn" href="/login">Masuk untuk melihat laporan</a>
    <a class="btn alt" href="{{ route('tkc.biodata') }}">Peserta berikutnya</a>
  </p>
</div></div>
@endsection
