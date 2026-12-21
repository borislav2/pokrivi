<?php

namespace App\Support;

use Throwable;

/**
 * Non-secret snapshot of the settings that decide whether the inquiry form saves and mails.
 * Used by `php artisan inquiries:diagnose` (CLI) and by the INQUIRY_DEBUG log (PHP-FPM / Apache),
 * so both sides can be compared through one short fingerprint. Never contains passwords,
 * tokens, addresses or personal data: identities are only short one-way hashes.
 */
class RuntimeInfo
{
    public static function snapshot(): array
    {
        $conn = (string) config('database.default');
        $db = (array) config("database.connections.$conn");
        $driver = (string) ($db['driver'] ?? '?');
        $dbName = (string) ($db['database'] ?? '');
        if ($driver === 'sqlite' && $dbName !== '' && $dbName !== ':memory:') {
            // Same resolution order as Laravel's SQLiteConnector (cwd first, then base_path).
            $dbName = realpath($dbName) ?: (realpath(base_path($dbName)) ?: $dbName);
        }

        $mailer = (string) config('mail.default');
        $smtp = (array) config('mail.mailers.smtp');
        $to = config('inquiries.notify_to');

        return [
            'shared' => [
                'app_env' => (string) config('app.env'),
                'form_enabled' => (bool) config('inquiries.enabled'),
                'db_connection' => $conn,
                'db_driver' => $driver,
                'db_identity' => self::hash($driver.'|'.($db['host'] ?? '').'|'.($db['port'] ?? '').'|'.$dbName),
                'mailer' => $mailer,
                'smtp_host' => $mailer === 'smtp' ? (string) ($smtp['host'] ?? '') : null,
                'smtp_port' => $mailer === 'smtp' ? (string) ($smtp['port'] ?? '') : null,
                'smtp_user_id' => $mailer === 'smtp' ? self::hash((string) ($smtp['username'] ?? '')) : null,
                'from_id' => self::hash((string) config('mail.from.address')),
                'notify_to_configured' => is_string($to) && filter_var($to, FILTER_VALIDATE_EMAIL) !== false,
                'notify_to_id' => is_string($to) && $to !== '' ? self::hash(strtolower($to)) : null,
                'session_driver' => (string) config('session.driver'),
                'cache_store' => (string) config('cache.default'),
                'queue_connection' => (string) config('queue.default'),
                'photo_disk' => (string) config('inquiries.disk'),
                'app_key_set' => filled(config('app.key')),
            ],
            'runtime' => [
                'sapi' => PHP_SAPI,
                'php_version' => PHP_VERSION,
                'php_ini' => (string) php_ini_loaded_file(),
                'user' => self::user(),
                'config_cached' => app()->configurationIsCached(),
                'upload_max_filesize' => (string) ini_get('upload_max_filesize'),
                'post_max_size' => (string) ini_get('post_max_size'),
                'storage_writable' => is_writable(storage_path()),
                'log_writable' => is_writable(storage_path('logs')),
                'inquiry_debug' => (bool) config('inquiries.debug'),
            ],
        ];
    }

    /** Same value on CLI and PHP-FPM when both really run with the same configuration. */
    public static function fingerprint(?array $snapshot = null): string
    {
        return substr(sha1(json_encode(($snapshot ?? self::snapshot())['shared'])), 0, 10);
    }

    private static function hash(string $value): ?string
    {
        return $value === '' || $value === '|||' ? null : substr(sha1('pokrivi-diag|'.$value), 0, 8);
    }

    private static function user(): string
    {
        try {
            if (function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
                return (string) (posix_getpwuid(posix_geteuid())['name'] ?? get_current_user());
            }
        } catch (Throwable) {
        }

        return get_current_user();
    }
}
