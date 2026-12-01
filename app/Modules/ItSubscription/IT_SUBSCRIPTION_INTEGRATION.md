# IT Subscription

Fitur ini terintegrasi ke SPA portal dan modul API Laravel.

- Jalankan `php artisan migrate` untuk membuat tabel subscription dan mencatat halaman IT Subscription.
- Halaman portal: `/it/subscriptions`; endpoint API: `/api/it-subscriptions`.
- Akses menggunakan permission halaman `it-subscriptions`; pengelolaan memerlukan akses edit.
- Pengingat email dijadwalkan setiap hari pukul 07:00 WIB. Pastikan scheduler Laravel berjalan melalui cron `* * * * * php artisan schedule:run`.
- Konfigurasi SMTP menggunakan variabel `MAIL_*` di `.env`.
- `php artisan it-subscribe:send-reminders --dry-run` menampilkan pengingat tanpa mengirim email.

Status dihitung dari End Date: `expired` jika sudah lewat, `renewal` jika tersisa 30 hari atau kurang, dan `active` selebihnya. Pengingat H-30, H-14, H-7, dan expired hanya dikirim sekali per tahap untuk setiap End Date. Data yang sudah expired lebih dari 14 hari dilewati. Aksi Renew memperbarui End Date dan menyimpan riwayat perpanjangan.
