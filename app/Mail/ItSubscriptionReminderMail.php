<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ItSubscriptionReminderMail extends Mailable
{
    /** @param array<string, array<int, array<string, mixed>>> $groups */
    public function __construct(public array $groups) {}

    public function envelope(): Envelope
    {
        $expired = count($this->groups['expired'] ?? []);
        $total = array_sum(array_map('count', $this->groups));

        return new Envelope(
            subject: '[IT Subscription] '.($expired ? "{$expired} expired, " : '')."{$total} subscription perlu perhatian",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'it-subscription::mail.it-subscription-reminder',
            with: [
                'labels' => [
                    'expired' => 'Sudah expired',
                    'd7' => 'H-7 · berakhir dalam ≤ 7 hari',
                    'd14' => 'H-14 · berakhir dalam ≤ 14 hari',
                    'd30' => 'H-30 · berakhir dalam ≤ 30 hari',
                ],
                'url' => url('/it/subscriptions'),
            ],
        );
    }
}
