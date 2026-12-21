<?php

/*
| Analytics is OFF unless an ID is configured, and even then nothing is loaded
| or sent until the visitor accepts it in the consent banner.
|
|   GTM_ID=GTM-XXXXXXX            Google Tag Manager container (recommended; configure GA4 inside GTM)
|   GA4_MEASUREMENT_ID=G-XXXXXXX  GA4 loaded directly - used only when GTM_ID is empty
|
| Events pushed (never any personal data): phone_click, quote_click, form_start,
| form_error, gallery_open, service_view, generate_lead. See docs/TRACKING.md.
*/

return [
    'gtm_id' => preg_match('/^GTM-[A-Z0-9]{4,12}$/', (string) env('GTM_ID')) ? env('GTM_ID') : null,
    'ga4_id' => preg_match('/^G-[A-Z0-9]{6,14}$/', (string) env('GA4_MEASUREMENT_ID')) ? env('GA4_MEASUREMENT_ID') : null,

    // Bump to ask every visitor for consent again (e.g. after adding a new category).
    'consent_version' => 1,
];
