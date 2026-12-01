<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $departmentId = DB::table('departments')->where('code', 'IT')->value('id');

        if ($departmentId === null) {
            return;
        }

        DB::table('pages')->updateOrInsert(
            ['key' => 'it-subscriptions'],
            [
                'department_id' => $departmentId,
                'name' => 'IT Subscription',
                'description' => 'Kelola masa berlaku subscription IT.',
                'route' => '/it/subscriptions',
                'icon' => 'cloud',
                'sort_order' => 21,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );
    }

    public function down(): void
    {
        DB::table('pages')->where('key', 'it-subscriptions')->delete();
    }
};
