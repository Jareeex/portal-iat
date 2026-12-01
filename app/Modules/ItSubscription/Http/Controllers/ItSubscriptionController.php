<?php

namespace App\Modules\ItSubscription\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ItSubscription\Models\ItSubscription;
use App\Modules\ItSubscription\Models\ItSubscriptionRenewal;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ItSubscriptionController extends Controller
{
    private const SORTS = ['subscription_type', 'project_name', 'vendor', 'end_date'];

    /**
     * @return array<string, mixed>
     */
    private function row(ItSubscription $subscription): array
    {
        $daysLeft = $subscription->daysLeft();

        return [
            'id' => $subscription->id,
            'subscription_type' => $subscription->subscription_type,
            'project_name' => $subscription->project_name,
            'vendor' => $subscription->vendor,
            'start_date' => $subscription->start_date?->toDateString(),
            'end_date' => $subscription->end_date->toDateString(),
            'cost' => $subscription->cost,
            'currency' => $subscription->currency,
            'notes' => $subscription->notes ?? '',
            'reminders_enabled' => $subscription->reminders_enabled,
            'days_left' => $daysLeft,
            'status' => ItSubscription::statusFor($daysLeft),
            'renewals' => $subscription->renewals->map(fn (ItSubscriptionRenewal $renewal): array => [
                'id' => $renewal->id,
                'previous_end_date' => $renewal->previous_end_date->toDateString(),
                'new_end_date' => $renewal->new_end_date->toDateString(),
                'cost' => $renewal->cost,
                'note' => $renewal->note,
                'by' => $renewal->user?->name,
                'at' => $renewal->created_at->toDateString(),
            ])->values()->all(),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'type' => ['nullable', 'string', 'max:100'],
            'project' => ['nullable', 'string', 'max:150'],
            'vendor' => ['nullable', 'string', 'max:150'],
            'end_month' => ['nullable', 'date_format:Y-m'],
            'status' => ['nullable', Rule::in(['active', 'renewal', 'expired'])],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $today = Carbon::today();
        $soon = $today->copy()->addDays(ItSubscription::RENEWAL_DAYS);
        $status = $filters['status'] ?? '';
        $month = $filters['end_month'] ?? '';
        $sort = $filters['sort'] ?? 'end_date';
        $direction = $filters['dir'] ?? 'asc';

        $subscriptions = ItSubscription::query()
            ->with(['renewals.user:id,name'])
            ->when($filters['type'] ?? null, fn ($query, $value) => $query->where('subscription_type', 'like', "%{$value}%"))
            ->when($filters['project'] ?? null, fn ($query, $value) => $query->where('project_name', 'like', "%{$value}%"))
            ->when($filters['vendor'] ?? null, fn ($query, $value) => $query->where('vendor', 'like', "%{$value}%"))
            ->when($month !== '', fn ($query) => $query
                ->whereYear('end_date', substr($month, 0, 4))
                ->whereMonth('end_date', substr($month, 5, 2)))
            ->when($status === 'expired', fn ($query) => $query->whereDate('end_date', '<', $today))
            ->when($status === 'renewal', fn ($query) => $query
                ->whereDate('end_date', '>=', $today)
                ->whereDate('end_date', '<=', $soon))
            ->when($status === 'active', fn ($query) => $query->whereDate('end_date', '>', $soon))
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (ItSubscription $subscription): array => $this->row($subscription));

        return response()->json([
            'subscriptions' => $subscriptions,
            'filters' => [
                'type' => $filters['type'] ?? '',
                'project' => $filters['project'] ?? '',
                'vendor' => $filters['vendor'] ?? '',
                'end_month' => $month,
                'status' => $status,
                'sort' => $sort,
                'dir' => $direction,
            ],
            'stats' => [
                'total' => ItSubscription::count(),
                'expired' => ItSubscription::whereDate('end_date', '<', $today)->count(),
                'renewal' => ItSubscription::whereDate('end_date', '>=', $today)
                    ->whereDate('end_date', '<=', $soon)
                    ->count(),
                'active' => ItSubscription::whereDate('end_date', '>', $soon)->count(),
            ],
            'types' => ItSubscription::query()
                ->distinct()
                ->orderBy('subscription_type')
                ->pluck('subscription_type'),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $subscription = ItSubscription::create(
            $request->validate($this->rules($request)) + ['created_by' => $request->user()->id],
        );
        $subscription->load('renewals.user:id,name');

        return response()->json(['data' => $this->row($subscription)], 201);
    }

    public function update(Request $request, ItSubscription $subscription): JsonResponse
    {
        $subscription->update($request->validate($this->rules($request)));
        $subscription->load('renewals.user:id,name');

        return response()->json(['data' => $this->row($subscription)]);
    }

    public function destroy(ItSubscription $subscription): JsonResponse
    {
        $subscription->delete();

        return response()->json([], 204);
    }

    public function renew(Request $request, ItSubscription $subscription): JsonResponse
    {
        $data = $request->validate([
            'new_end_date' => ['required', 'date', 'after:'.$subscription->end_date->toDateString()],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($subscription, $data, $request): void {
            ItSubscriptionRenewal::create([
                'subscription_id' => $subscription->id,
                'previous_end_date' => $subscription->end_date,
                'new_end_date' => $data['new_end_date'],
                'cost' => $data['cost'] ?? null,
                'note' => $data['note'] ?? null,
                'user_id' => $request->user()->id,
            ]);
            $subscription->update([
                'end_date' => $data['new_end_date'],
                'cost' => $data['cost'] ?? $subscription->cost,
                'reminders_enabled' => true,
            ]);
        });

        $subscription->load('renewals.user:id,name');

        return response()->json(['data' => $this->row($subscription)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Request $request): array
    {
        return [
            'subscription_type' => ['required', 'string', 'max:100'],
            'project_name' => ['required', 'string', 'max:150'],
            'vendor' => ['required', 'string', 'max:150'],
            'start_date' => ['nullable', 'date'],
            'end_date' => [
                'required',
                'date',
                Rule::when($request->filled('start_date'), ['after_or_equal:start_date']),
            ],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'currency' => ['nullable', Rule::in(['IDR', 'USD', 'EUR', 'SGD'])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'reminders_enabled' => ['boolean'],
        ];
    }
}
