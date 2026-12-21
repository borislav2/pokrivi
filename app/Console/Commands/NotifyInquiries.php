<?php

namespace App\Console\Commands;

use App\Models\Inquiry;
use App\Services\InquiryNotifier;
use Illuminate\Console\Command;

class NotifyInquiries extends Command
{
    protected $signature = 'inquiries:notify {--id= : Retry one inquiry id} {--dry-run : List what would be sent}';

    protected $description = 'Retry owner notifications for inquiries whose e-mail is pending or failed';

    public function handle(InquiryNotifier $notifier): int
    {
        $query = Inquiry::query()
            ->whereIn('notification_status', [Inquiry::NOTIFICATION_PENDING, Inquiry::NOTIFICATION_FAILED])
            ->when($this->option('id'), fn ($q, $id) => $q->whereKey($id))
            ->oldest()
            ->limit((int) config('inquiries.retry_batch'));

        $sent = $failed = 0;

        foreach ($query->get() as $inquiry) {
            if ($this->option('dry-run')) {
                $this->line("would notify #{$inquiry->id} ({$inquiry->notification_status})");

                continue;
            }

            $notifier->send($inquiry) ? $sent++ : $failed++;
        }

        $this->info("sent: {$sent}, failed: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
