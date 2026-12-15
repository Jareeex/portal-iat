<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('departments')->updateOrInsert(
            ['code' => 'OPS'],
            ['name' => 'Operation', 'has_full_access' => false, 'created_at' => $now, 'updated_at' => $now],
        );

        $departmentId = DB::table('departments')->where('code', 'OPS')->value('id');
        DB::table('pages')->updateOrInsert(
            ['key' => 'tkc-reports'],
            [
                'department_id' => $departmentId,
                'name' => 'TKC Reports',
                'description' => 'Lihat hasil TKC EC155 B1 dan unduh laporan PDF. Master dapat memberi akses per pengguna melalui menu Access.',
                'route' => '/tkc/reports',
                'icon' => 'file-text',
                'sort_order' => 40,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );
    }

    public function down(): void
    {
        $now = now();
        DB::table('departments')->updateOrInsert(
            ['code' => 'TKC'],
            ['name' => 'Technical Knowledge Check', 'has_full_access' => false, 'created_at' => $now, 'updated_at' => $now],
        );

        $departmentId = DB::table('departments')->where('code', 'TKC')->value('id');
        DB::table('pages')->where('key', 'tkc-reports')->update([
            'department_id' => $departmentId,
            'updated_at' => $now,
        ]);
    }
};