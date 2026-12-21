<?php

/*
| Data for the privacy and cookie policy DRAFTS (/poveritelnost, /biskvitki).
|
| Nothing here is invented: every value that is not known stays null and is shown
| in the page as a visible "[ДА СЕ ПОТВЪРДИ: ...]" marker. While LEGAL_PAGES_CONFIRMED is
| false the pages carry a "ЧЕРНОВА" notice and are noindex. Set it to true only after the
| owner (and a lawyer) have confirmed the texts and filled in the data.
*/

return [
    'confirmed' => (bool) env('LEGAL_PAGES_CONFIRMED', false),

    'company_name' => env('LEGAL_COMPANY_NAME'),      // пълно наименование / име на ЕТ
    'company_id' => env('LEGAL_COMPANY_ID'),          // ЕИК / БУЛСТАТ
    'company_address' => env('LEGAL_COMPANY_ADDRESS'),
    'last_updated' => env('LEGAL_LAST_UPDATED'),      // напр. 2026-12-21
    'server_log_retention' => env('LEGAL_SERVER_LOG_RETENTION'), // срок за лог файловете на уеб сървъра
    'inquiry_retention' => env('LEGAL_INQUIRY_RETENTION'),       // срок за запазване на текстовите данни от запитванията
    'hosting_provider' => env('LEGAL_HOSTING_PROVIDER'),
    'mail_provider' => env('LEGAL_MAIL_PROVIDER'),
];
