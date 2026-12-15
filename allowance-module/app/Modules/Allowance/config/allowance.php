<?php

use App\Modules\Hr\Models\Employee;

return [
    'route' => [
        'prefix' => 'api/allowances',
        'name' => 'allowances.',
        'middleware' => ['api', 'auth:sanctum'],
    ],

    // Model employee harus punya relasi user() dan kolom employee_number.
    'employee_model' => Employee::class,

    /*
     * Sumber data absensi. SESUAIKAN dengan tabel attendances lu.
     * Jumlah hadir = jumlah TANGGAL berbeda per karyawan dalam periode (2x scan di hari yang sama dihitung 1).
     */
    'attendance' => [
        'table' => 'attendances',
        'date_column' => 'attendance_date',
        'employee_column' => 'employee_id',   // kolom yang menunjuk ke karyawan
        'refers_to' => 'employee',      // 'employee' = employees.id | 'user' = users.id
        'status_column' => null,            // mis. 'status' kalau ada absen alpa/izin di tabel yang sama
        'present_statuses' => [],             // mis. ['hadir', 'present', 'telat']; kosong = semua baris dihitung
    ],

    // Dipakai untuk memetakan periode bulanan lama saat migrasi ke rentang tanggal.
    'period_start_day' => 1,

    'csv_delimiter' => ';',
];
