<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            || $response->getStatusCode() < 200
            || $response->getStatusCode() >= 400
            || str_starts_with($request->path(), 'up')
        ) {
            return $response;
        }

        $user = $request->user();
        if (! $user instanceof User) {
            $user = auth('sanctum')->user();
        }

        $context = collect($request->except([
            'password',
            'password_confirmation',
            'current_password',
            'token',
            'instructor_signature',
            'signature',
            'file',
            'image',
        ]))->except(['answers'])->toArray();

        $menu = $this->menu($request);
        $title = $this->title($request, $context);
        $description = $this->description($request, $context, $menu, $title);

        ActivityLog::query()->create([
            'user_id' => $user instanceof User ? $user->id : null,
            'actor_name' => $user instanceof User
                ? $user->name
                : $this->publicActorName($request, $context),
            'actor_type' => $user instanceof User ? 'user' : 'public',
            'action' => strtoupper($request->method()).' '.($request->route()?->getName() ?? $request->path()),
            'description' => $description,
            'method' => strtoupper($request->method()),
            'path' => '/'.$request->path(),
            'ip_address' => $request->ip(),
            'context' => $context,
        ]);

        return $response;
    }

    private function description(Request $request, array $context, string $menu, string $title): string
    {
        $path = '/'.$request->path();

        if (str_starts_with($path, '/tkc/')) {
            $title = $title !== '-' ? $title : 'Peserta TKC';

            if (str_contains($path, '/tes/')) {
                return 'Mengumpulkan hasil tes TKC: '.$title;
            }

            if ($request->isMethod('post')) {
                return 'Mengisi form TKC publik: '.$title;
            }
        }

        $method = strtoupper($request->method());
        $verb = match ($method) {
            'POST' => 'Menambah atau memproses',
            'PUT', 'PATCH' => 'Memperbarui',
            'DELETE' => 'Menghapus',
            default => 'Melakukan aktivitas pada',
        };

        return $title !== '-'
            ? $verb.' '.$menu.' - '.$title
            : $verb.' '.$menu;
    }

    private function menu(Request $request): string
    {
        $path = '/'.$request->path();

        return match (true) {
            str_contains($path, '/auth/login') => 'Login Portal',
            str_contains($path, '/auth/logout') => 'Logout Portal',
            str_contains($path, '/auth/password') => 'Password Akun',
            str_contains($path, '/tkc/reports') => 'Laporan TKC',
            str_contains($path, '/it-subscriptions') => 'IT Subscription',
            str_contains($path, '/it-assets') => 'IT Assets',
            str_contains($path, '/it-tickets') => 'IT Tickets',
            str_contains($path, '/training/program') => 'Training Program',
            str_contains($path, '/training') => 'Training Record',
            str_contains($path, '/allowance') || str_contains($path, '/allowances') => 'Allowance',
            str_contains($path, '/attendance') => 'Attendance',
            str_contains($path, '/leave') || str_contains($path, '/leaves') => 'Leave / Cuti',
            str_contains($path, '/employees') => 'Employees',
            str_contains($path, '/fis') || str_contains($path, '/flights') => 'Flight Information Sheet',
            str_contains($path, '/departments') => 'Departments',
            str_contains($path, '/users') => 'Users',
            str_contains($path, '/pages') => 'Pages / Menu',
            str_contains($path, '/notifications') => 'Notifications',
            str_contains($path, '/master/') => 'Master',
            default => 'Portal',
        };
    }

    private function title(Request $request, array $context): string
    {
        foreach ([
            'project_name', 'full_name', 'name', 'nama', 'title', 'subject',
            'flight_no', 'employee_name', 'package_name', 'vendor', 'license_no',
            'code', 'end_date', 'attendance_date', 'work_location_name',
        ] as $key) {
            if (isset($context[$key]) && is_scalar($context[$key]) && trim((string) $context[$key]) !== '') {
                return trim((string) $context[$key]);
            }
        }

        foreach ($request->route()?->parameters() ?? [] as $parameter) {
            if (is_object($parameter)) {
                foreach (['project_name', 'full_name', 'name', 'flight_no', 'title', 'code'] as $key) {
                    $value = $parameter->{$key} ?? null;
                    if (is_scalar($value) && trim((string) $value) !== '') {
                        return trim((string) $value);
                    }
                }
            } elseif (is_scalar($parameter) && trim((string) $parameter) !== '') {
                return trim((string) $parameter);
            }
        }

        return '-';
    }

    private function publicActorName(Request $request, array $context): string
    {
        foreach (['full_name', 'name', 'nama', 'email'] as $key) {
            if (isset($context[$key]) && is_string($context[$key]) && trim($context[$key]) !== '') {
                return trim($context[$key]);
            }
        }

        return 'Pengguna publik '.($request->ip() ?? '-');
    }
}
