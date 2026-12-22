<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Contoh fitur yang dikunci per-user lewat middleware page.access:reports.
 * Ganti isinya dengan logic report yang sebenarnya nanti.
 */
class ReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $logs = ActivityLog::query()
            ->with('user:id,name,email')
            ->latest('id')
            ->paginate(50);

        return response()->json($logs->through(function (ActivityLog $log): array {
            $context = $log->context ?? [];
            $path = $log->path;

            $menu = match (true) {
                str_contains($path, '/it-subscriptions') => 'IT Subscription',
                str_contains($path, '/it-assets') => 'IT Assets',
                str_contains($path, '/it-tickets') => 'IT Tickets',
                str_contains($path, '/training/program') => 'Training Program',
                str_contains($path, '/training') => 'Training Record',
                str_contains($path, '/allowance') || str_contains($path, '/allowances') => 'Allowance',
                str_contains($path, '/attendance') => 'Attendance',
                str_contains($path, '/leave') || str_contains($path, '/leaves') => 'Leave / Cuti',
                str_contains($path, '/tkc/reports') => 'Laporan TKC',
                str_starts_with($path, '/tkc/') => 'TKC Publik',
                str_contains($path, '/fis') || str_contains($path, '/flights') => 'Flight Information Sheet',
                str_contains($path, '/employees') => 'Employees',
                str_contains($path, '/departments') => 'Departments',
                str_contains($path, '/users') => 'Users',
                str_contains($path, '/pages') => 'Pages / Menu',
                str_contains($path, '/notifications') => 'Notifications',
                str_contains($path, '/master/') => 'Master',
                str_contains($path, '/auth/login') => 'Login Portal',
                str_contains($path, '/auth/logout') => 'Logout Portal',
                str_contains($path, '/auth/password') => 'Password Akun',
                default => 'Portal',
            };

            $title = '-';
            foreach ([
                'project_name', 'full_name', 'name', 'nama', 'title', 'subject',
                'flight_no', 'employee_name', 'package_name', 'vendor', 'license_no',
                'code', 'end_date', 'attendance_date', 'work_location_name',
            ] as $key) {
                if (isset($context[$key]) && is_scalar($context[$key]) && trim((string) $context[$key]) !== '') {
                    $title = trim((string) $context[$key]);
                    break;
                }
            }

            return [
            'id' => $log->id,
            'actor_name' => $log->user?->name ?? $log->actor_name,
            'actor_type' => $log->actor_type,
            'action' => $log->action,
            'description' => $log->description,
            'method' => $log->method,
            'path' => $log->path,
            'ip_address' => $log->ip_address,
            'context' => $log->context,
            'menu' => $menu,
            'title' => $title,
            'created_at' => $log->created_at?->toIso8601String(),
            ];
        }));
    }
}
