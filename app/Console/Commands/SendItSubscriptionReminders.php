<?php

namespace App\Console\Commands;

use App\Mail\ItSubscriptionReminderMail;
use App\Models\User;
use App\Modules\ItSubscription\Models\ItSubscription;
use App\Modules\ItSubscription\Models\ItSubscriptionReminder;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendItSubscriptionReminders extends Command
{
    protected $signature = 'it-subscribe:send-reminders {--dry-run : Tampilkan saja tanpa mengirim / mencatat}';

    protected $description = 'Kirim email pengingat IT Subscription (H-30, H-14, H-7, expired) ke master';

    private const EXPIRED_NOTIFY_DAYS = 14;

    private const NOTIFY_ROLE = 'master';

    public function handle(): int
    {
        $today = Carbon::today();
        $subscriptions = ItSubscription::query()
            ->where('reminders_enabled', true)
            ->whereDate('end_date', '>=', $today->copy()->subDays(self::EXPIRED_NOTIFY_DAYS))
            ->whereDate('end_date', '<=', $today->copy()->addDays(ItSubscription::RENEWAL_DAYS))
            ->orderBy('end_date')
            ->get();

        $sent = ItSubscriptionReminder::query()
            ->whereIn('subscription_id', $subscriptions->pluck('id'))
            ->get()
            ->map(fn (ItSubscriptionReminder $reminder): string => "{$reminder->subscription_id}|{$reminder->end_date->toDateString()}|{$reminder->stage}")
            ->flip();

        $groups = ['expired' => [], 'd7' => [], 'd14' => [], 'd30' => []];
        $due = [];

        foreach ($subscriptions as $subscription) {
            $daysLeft = $subscription->daysLeft();
            $stage = ItSubscription::stageFor($daysLeft);

            if (! $stage || $sent->has("{$subscription->id}|{$subscription->end_date->toDateString()}|{$stage}")) {
                continue;
            }

            $groups[$stage][] = [
                'type' => $subscription->subscription_type,
                'project' => $subscription->project_name,
                'vendor' => $subscription->vendor,
                'end_date' => $subscription->end_date->translatedFormat('d M Y'),
                'days' => $daysLeft,
            ];
            $due[] = [$subscription, $stage];
        }

        if ($due === []) {
            $this->info('Tidak ada pengingat yang perlu dikirim.');

            return self::SUCCESS;
        }

        $this->table(
            ['Stage', 'Type', 'Project', 'Vendor', 'End Date', 'Sisa hari'],
            collect($due)->map(fn (array $item): array => [
                $item[1],
                $item[0]->subscription_type,
                $item[0]->project_name,
                $item[0]->vendor,
                $item[0]->end_date->toDateString(),
                $item[0]->daysLeft(),
            ])->all(),
        );

        $emails = User::query()
            ->where('role', self::NOTIFY_ROLE)
            ->whereNotNull('email')
            ->pluck('email')
            ->unique()
            ->values();

        if ($emails->isEmpty()) {
            $this->error('Tidak ada user dengan role "'.self::NOTIFY_ROLE.'" yang punya email. Pengingat belum dikirim.');

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->info('[dry-run] Akan dikirim ke: '.$emails->implode(', '));

            return self::SUCCESS;
        }

        $sentCount = 0;

        foreach ($emails as $email) {
            try {
                Mail::to($email)->send(new ItSubscriptionReminderMail($groups));
                $sentCount++;
            } catch (\Throwable $exception) {
                $this->error("Gagal kirim ke {$email}: ".$exception->getMessage());
            }
        }

        if ($sentCount === 0) {
            return self::FAILURE;
        }

        foreach ($due as [$subscription, $stage]) {
            ItSubscriptionReminder::query()->firstOrCreate(
                [
                    'subscription_id' => $subscription->id,
                    'end_date' => $subscription->end_date->toDateString(),
                    'stage' => $stage,
                ],
                ['recipients' => $sentCount, 'sent_at' => now()],
            );
        }

        $this->info('Terkirim ke '.$sentCount.' penerima ('.count($due).' subscription).');

        return self::SUCCESS;
    }
}
