<?php

namespace App\Console\Commands;

use App\Models\InquiryPhoto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneInquiryPhotos extends Command
{
    protected $signature = 'inquiries:prune-photos {--days= : Override retention (days)}';

    protected $description = 'Delete inquiry photos (files and rows) older than the configured retention';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?? config('inquiries.photos.retention_days'));
        $disk = Storage::disk(config('inquiries.disk'));
        $count = 0;

        InquiryPhoto::where('created_at', '<', now()->subDays($days))->each(function (InquiryPhoto $photo) use ($disk, &$count) {
            $disk->delete($photo->path);
            $photo->delete();
            $count++;
        });

        $this->info("deleted photos: {$count}");

        return self::SUCCESS;
    }
}
