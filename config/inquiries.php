<?php

/*
| Inquiry form ("Заявете оглед на покрива").
|
| The feature is OFF by default. Do not enable it in production until the
| database, SMTP delivery and privacy notice have been verified
| (see docs/INQUIRIES.md, "Production activation checklist").
*/

return [
    // Master switch: when false the form is not shown and POST /zapitvane returns 404.
    'enabled' => (bool) env('INQUIRY_FORM_ENABLED', false),

    // Temporary diagnostics: logs pipeline stages (inquiry_received ... inquiry_exception) without personal data.
    // Leave OFF in normal operation; see docs/INQUIRIES.md "Диагностика".
    'debug' => (bool) env('INQUIRY_DEBUG', false),

    // The only address notifications are sent to. No fallback and no copies
    // (never Creatium Lab) - set it explicitly to the business owner's mailbox.
    'notify_to' => env('INQUIRY_NOTIFY_TO'),

    // Optional link to the privacy notice shown next to the consent checkbox.
    'privacy_url' => env('INQUIRY_PRIVACY_URL'),

    // Private storage for photos (never the public disk).
    'disk' => env('INQUIRY_PHOTO_DISK', 'local'),
    'directory' => 'inquiries',

    'photos' => [
        'max_files' => 5,
        'max_kb' => 5120,                // 5 MB each
        'max_dimension' => 10000,        // px, width and height
        'min_dimension' => 100,
        'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        // Photos older than this are deleted by `inquiries:prune-photos`.
        'retention_days' => (int) env('INQUIRY_PHOTO_RETENTION_DAYS', 30),
        // Lifetime of the signed links placed in the notification e-mail.
        'link_ttl_hours' => (int) env('INQUIRY_PHOTO_LINK_TTL_HOURS', 72),
    ],

    // Rate limit per IP address.
    'rate_limit' => [
        'per_minute' => (int) env('INQUIRY_RATE_PER_MINUTE', 3),
        'per_hour' => (int) env('INQUIRY_RATE_PER_HOUR', 10),
    ],

    // Retry command safety limit.
    'retry_batch' => 25,
];
