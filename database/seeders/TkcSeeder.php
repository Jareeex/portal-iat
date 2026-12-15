<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Package;
use App\Models\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class TkcSeeder extends Seeder
{
    /**
     * Membuat paket 00-05. Paket diaktifkan otomatis bila file
     * database/data/paket_XX.json tersedia (saat ini baru paket 01).
     */
    public function run(): void
    {
        $department = Department::updateOrCreate(
            ['code' => 'TKC'],
            ['name' => 'Technical Knowledge Check', 'has_full_access' => false],
        );

        Page::updateOrCreate(
            ['key' => 'tkc-reports'],
            [
                'department_id' => $department->id,
                'name' => 'TKC Reports',
                'description' => 'Lihat hasil TKC EC155 B1 dan unduh laporan PDF. Master dapat memberi akses per pengguna melalui menu Access.',
                'route' => '/tkc/reports',
                'icon' => 'file-text',
                'sort_order' => 40,
                'is_active' => true,
            ],
        );

        foreach (range(0, 5) as $i) {
            $code = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $package = Package::updateOrCreate(
                ['code' => $code],
                ['name' => "EC 155 B1_{$code}"]
            );

            $file = database_path("data/paket_{$code}.json");
            if (! File::exists($file)) {
                $package->update(['is_active' => false]);

                continue;
            }

            $data = json_decode(File::get($file), true);
            $package->questions()->delete();
            foreach ($data['questions'] as $q) {
                $package->questions()->create([
                    'number' => $q['no'],
                    'text' => $q['text'],
                    'option_a' => $q['options']['a'],
                    'option_b' => $q['options']['b'],
                    'option_c' => $q['options']['c'],
                    'option_d' => $q['options']['d'],
                    'correct' => $q['answer'],
                ]);
            }
            $package->update(['is_active' => true]);
        }
    }
}
