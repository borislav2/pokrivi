<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Read-only readiness check before enabling the inquiry form. Prints no secrets or personal data. */
class CheckInquirySetup extends Command
{
    protected $signature = 'inquiries:check';

    protected $description = 'Check PHP limits, storage, database and mail settings needed by the inquiry form (read-only)';

    private int $problems = 0;

    public function handle(): int
    {
        $photos = config('inquiries.photos');
        $perFile = $photos['max_kb'] * 1024;
        $total = $perFile * $photos['max_files'];

        $this->line('Form flag INQUIRY_FORM_ENABLED: '.(config('inquiries.enabled') ? 'ON' : 'off'));

        $this->check('APP_ENV=production', app()->environment('production'), 'warn');
        $this->check('APP_DEBUG=false', ! config('app.debug'), 'fail');
        $this->check('APP_URL is https://pokrivi-burgas.eu', rtrim((string) config('app.url'), '/') === 'https://pokrivi-burgas.eu', 'warn');

        $this->check('upload_max_filesize >= '.($perFile >> 20).' MB (now '.ini_get('upload_max_filesize').')', $this->bytes(ini_get('upload_max_filesize')) >= $perFile, 'fail');
        $this->check('post_max_size >= '.(($total + (2 << 20)) >> 20).' MB for '.$photos['max_files'].' photos (now '.ini_get('post_max_size').')', $this->bytes(ini_get('post_max_size')) >= $total + (2 << 20), 'fail');
        $this->check('max_file_uploads >= '.$photos['max_files'].' (now '.ini_get('max_file_uploads').')', (int) ini_get('max_file_uploads') >= $photos['max_files'], 'fail');
        $this->check('file_uploads enabled', (bool) ini_get('file_uploads'), 'fail');
        $this->check('PHP extension fileinfo', extension_loaded('fileinfo'), 'fail');
        $this->check('PHP extension gd or imagick (image validation)', extension_loaded('gd') || extension_loaded('imagick'), 'fail');

        try {
            $disk = Storage::disk(config('inquiries.disk'));
            $probe = config('inquiries.directory').'/.check-'.bin2hex(random_bytes(4));
            $disk->put($probe, 'x');
            $writable = $disk->exists($probe);
            $disk->delete($probe);
        } catch (Throwable) {
            $writable = false;
        }
        $this->check('private photo storage is writable', $writable, 'fail');
        $this->check('photo disk is not public', config('inquiries.disk') !== 'public', 'fail');

        try {
            DB::connection()->getPdo();
            $this->check('database reachable', true, 'fail');
            $this->check('tables inquiries + inquiry_photos exist (run php artisan migrate --force)', Schema::hasTable('inquiries') && Schema::hasTable('inquiry_photos'), 'fail');
        } catch (Throwable) {
            $this->check('database reachable', false, 'fail');
        }

        $to = config('inquiries.notify_to');
        $this->check('INQUIRY_NOTIFY_TO is a valid address', is_string($to) && filter_var($to, FILTER_VALIDATE_EMAIL), 'fail');
        $mailer = (string) config('mail.default');
        $this->check('MAIL_MAILER sends real mail (now: '.$mailer.')', ! in_array($mailer, ['log', 'array', 'null'], true), 'fail');
        if ($mailer === 'smtp') {
            $this->check('MAIL_HOST set', filled(config('mail.mailers.smtp.host')) && config('mail.mailers.smtp.host') !== '127.0.0.1', 'fail');
            $this->check('MAIL_USERNAME and MAIL_PASSWORD set (values not shown)', filled(config('mail.mailers.smtp.username')) && filled(config('mail.mailers.smtp.password')), 'warn');
        }
        $this->check('MAIL_FROM_ADDRESS is not the example default', filled(config('mail.from.address')) && ! str_contains((string) config('mail.from.address'), 'example'), 'fail');

        $this->check('config is cached (php artisan config:cache)', app()->configurationIsCached(), 'warn');
        $this->check('routes are cached (php artisan route:cache)', app()->routesAreCached(), 'warn');
        $this->check('public/build/manifest.json exists (npm run build)', file_exists(public_path('build/manifest.json')), 'fail');
        $this->check('public/storage symlink absent (photos must stay private)', ! is_link(public_path('storage')) || ! str_contains((string) readlink(public_path('storage')), 'private'), 'fail');

        $this->newLine();
        $this->line($this->problems === 0 ? '<info>All checks passed.</info>' : "<error>{$this->problems} blocking problem(s).</error>");

        return $this->problems === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function check(string $label, bool $ok, string $level): void
    {
        if ($ok) {
            $this->line("  <info>OK  </info> $label");

            return;
        }
        if ($level === 'fail') {
            $this->problems++;
            $this->line("  <error>FAIL</error> $label");
        } else {
            $this->line("  <comment>WARN</comment> $label");
        }
    }

    private function bytes(string|false $value): int
    {
        $value = trim((string) $value);
        if ($value === '-1') {
            return PHP_INT_MAX;
        }
        $n = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $n << 30,
            'm' => $n << 20,
            'k' => $n << 10,
            default => $n,
        };
    }
}
