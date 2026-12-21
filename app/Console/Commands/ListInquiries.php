<?php

namespace App\Console\Commands;

use App\Models\Inquiry;
use Illuminate\Console\Command;

class ListInquiries extends Command
{
    protected $signature = 'inquiries:list {--status= : new|contacted|closed} {--csv : Output CSV} {--limit=50}';

    protected $description = 'List saved inquiries (recovery path when e-mail delivery fails)';

    public function handle(): int
    {
        $rows = Inquiry::query()
            ->when($this->option('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()->limit((int) $this->option('limit'))->withCount('photos')->get()
            ->map(fn (Inquiry $i) => [
                $i->id, $i->created_at->timezone('Europe/Sofia')->format('Y-m-d H:i'), $i->phone,
                $i->name, $i->location, $i->service, $i->urgency, $i->status, $i->notification_status,
                $i->photos_count, preg_replace('/\s+/', ' ', (string) $i->message),
            ])->all();

        $headers = ['id', 'created', 'phone', 'name', 'location', 'service', 'leak', 'status', 'mail', 'photos', 'message'];

        if ($this->option('csv')) {
            $out = fopen('php://temp', 'w+');
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            rewind($out);
            $this->output->write(stream_get_contents($out));
            fclose($out);
        } else {
            $this->table($headers, $rows);
        }

        return self::SUCCESS;
    }
}
