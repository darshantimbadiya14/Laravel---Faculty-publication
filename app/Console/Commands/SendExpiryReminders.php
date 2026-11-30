<?php

namespace App\Console\Commands;

use App\Mail\CertificateExpiryReminder;
use App\Models\Certification;
use App\Models\ExpiryNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendExpiryReminders extends Command
{
    protected $signature = 'certificates:send-reminders';

    protected $description = 'Mark lapsed certificates as expired and e-mail reminders 30, 15 and 7 days before expiry';

    /** Smallest first, so a certificate that is 5 days from expiry gets the "7 days" reminder. */
    private const THRESHOLDS = [7, 15, 30];

    public function handle(): int
    {
        // 1) Mark certificates whose expiry date has passed as "expired"
        $expired = 0;
        Certification::where('status', 'active')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', today())
            ->get()
            ->each(function (Certification $c) use (&$expired) {
                $c->update(['status' => 'expired']);
                $expired++;
            });

        // 2) Send reminders
        $sent = 0;
        $certifications = Certification::with('employee')->expiringSoon(30)->get();

        foreach ($certifications as $c) {
            $days = $c->days_left;

            $threshold = collect(self::THRESHOLDS)->first(fn ($t) => $days <= $t);
            if ($threshold === null) {
                continue;
            }

            $email = $c->employee?->email;
            if (! $email) {
                continue;
            }

            $alreadySent = ExpiryNotification::where('certification_id', $c->id)
                ->where('days_before', $threshold)
                ->whereDate('expiry_date', $c->expiry_date)
                ->exists();

            if ($alreadySent) {
                continue;
            }

            try {
                Mail::to($email)->send(new CertificateExpiryReminder($c, $days));
            } catch (\Throwable $e) {
                $this->warn("Could not send mail for {$c->certificate_number}: " . $e->getMessage());
                continue;
            }

            ExpiryNotification::create([
                'certification_id' => $c->id,
                'days_before'      => $threshold,
                'expiry_date'      => $c->expiry_date->toDateString(),
                'sent_to'          => $email,
                'sent_at'          => now(),
            ]);

            $sent++;
        }

        $this->info("Done. Marked expired: {$expired}. Reminder e-mails sent: {$sent}.");

        return self::SUCCESS;
    }
}
