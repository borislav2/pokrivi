<?php

namespace App\Console\Commands;

use App\Support\RuntimeInfo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Read-only: prints the non-secret runtime snapshot and a fingerprint to compare with the INQUIRY_DEBUG log written by PHP-FPM/Apache. */
class DiagnoseInquiries extends Command
{
    protected $signature = 'inquiries:diagnose';

    protected $description = 'Print the non-secret settings that decide whether inquiries are saved and mailed (read-only)';

    public function handle(): int
    {
        $snap = RuntimeInfo::snapshot();

        foreach (['shared' => 'Shared settings (must be identical on CLI and web)', 'runtime' => 'This process only (may differ)'] as $group => $title) {
            $this->newLine();
            $this->line("<info>$title</info>");
            foreach ($snap[$group] as $key => $value) {
                $this->line(sprintf('  %-22s %s', $key, is_bool($value) ? ($value ? 'yes' : 'no') : ($value === null || $value === '' ? '-' : $value)));
            }
        }

        $this->newLine();
        $this->line('<info>Database (read-only counts)</info>');
        try {
            $has = Schema::hasTable('inquiries');
            $this->line('  inquiries table        '.($has ? 'exists' : 'MISSING'));
            if ($has) {
                $this->line('  inquiries rows         '.DB::table('inquiries')->count());
                $this->line('  by notification_status '.json_encode(DB::table('inquiries')->select('notification_status', DB::raw('count(*) as n'))->groupBy('notification_status')->pluck('n', 'notification_status')->all()));
            }
        } catch (Throwable $e) {
            $this->line('  <error>database error: '.$e::class.'</error>');
        }

        $this->newLine();
        $this->line('<info>FINGERPRINT: '.RuntimeInfo::fingerprint($snap).'</info>');
        $this->line('Compare it with the `fp` field of the `inquiry_received` log line written by the web server (INQUIRY_DEBUG=true).');
        $this->line('Same fingerprint = CLI and web use the same database/mail/form settings. Different = the web server reads another configuration.');

        return self::SUCCESS;
    }
}
