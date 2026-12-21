<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Stage log for the inquiry pipeline, enabled with INQUIRY_DEBUG=true (off by default).
 *
 * Only whitelisted, non-personal context keys are ever written (see ALLOWED): no phone,
 * name, message, photo, token, password or address can reach the log through this class.
 */
class InquiryDebug
{
    private const ALLOWED = ['reason', 'inquiry_id', 'photos', 'fields', 'exception', 'status', 'runtime', 'enabled'];

    private static ?string $ref = null;

    /** New correlation id per request, so one submission can be followed across stages. */
    public static function start(): string
    {
        return self::$ref = bin2hex(random_bytes(4));
    }

    public static function ref(): string
    {
        return self::$ref ??= bin2hex(random_bytes(4));
    }

    public static function log(string $stage, array $context = [], string $level = 'info'): void
    {
        if (! config('inquiries.debug')) {
            return;
        }

        self::write($stage, $context, $level);
    }

    /** Spam rejections are always recorded (without personal data) so a false positive is never invisible. */
    public static function spam(string $reason): void
    {
        self::write('inquiry_spam_rejected', ['reason' => $reason], 'warning');
    }

    public static function exception(Throwable $e, string $where): void
    {
        self::log('inquiry_exception', ['reason' => $where, 'exception' => $e::class], 'error');
    }

    private static function write(string $stage, array $context, string $level): void
    {
        $safe = ['ref' => self::ref(), 'fp' => RuntimeInfo::fingerprint(), 'sapi' => PHP_SAPI];
        foreach (array_intersect_key($context, array_flip(self::ALLOWED)) as $key => $value) {
            $safe[$key] = self::scrub($value);
        }

        try {
            Log::log($level, $stage, $safe);
        } catch (Throwable) {
            // Logging must never break the request.
        }
    }

    private static function scrub(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($v) => self::scrub($v), $value);
        }

        return is_scalar($value) || $value === null ? (is_string($value) ? mb_substr($value, 0, 120) : $value) : '[object]';
    }
}
