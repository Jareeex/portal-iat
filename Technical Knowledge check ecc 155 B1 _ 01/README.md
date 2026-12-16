# Technical Knowledge Check EC155 B1 – Portal IAT

TKC berjalan di aplikasi Portal IAT:

- Peserta mengisi biodata dan memulai tes tanpa login di `/tkc`.
- Paket dapat dimulai jika bank soal `database/data/paket_XX.json` tersedia dan sudah dimuat oleh seeder. Paket tanpa data soal tetap nonaktif.
- Setelah tes dikumpulkan, hasil tidak ditampilkan secara publik. User harus login dan diberi akses **TKC Reports** oleh Master melalui **Master Panel → Access** untuk melihat hasil dan mengunduh PDF.
- Laporan PDF hanya tersedia setelah pengesahan instructor (tanda tangan, nama, dan No. LOA) disimpan.

Setelah deploy, jalankan `php artisan migrate` lalu `php artisan db:seed --class=TkcSeeder` untuk membuat paket TKC dan halaman TKC Reports.

Pertanyaan paket disimpan di `database/data/paket_XX.json` dengan struktur yang sama seperti `paket_01.json` (`no`, `text`, `options` a–d, `answer`). Seeder membuat paket `00`–`05` dan hanya mengaktifkan paket yang memiliki data soal.

Batas lulus default 75%. Atur melalui `.env` menggunakan `TKC_PASS_PERCENT`.
