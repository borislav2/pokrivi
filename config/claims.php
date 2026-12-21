<?php

/*
| Marketing claims that are NOT yet confirmed by the business owner.
|
| Every flag is OFF by default, so the public site (pages, meta tags, JSON-LD,
| the social image text) shows none of them. Switch one on in .env only after
| the owner has confirmed the exact wording AND can prove it:
|
|   CLAIM_FREE_INSPECTION=true      "безплатен оглед" / "безплатна оферта"
|   CLAIM_WARRANTY=true             "гаранция" (the numbers below must be exact)
|   CLAIM_EXPERIENCE=true           "20+ години опит"
|   CLAIM_PROJECTS=true             "1000+ изпълнени проекта"
*/

return [
    'free_inspection' => (bool) env('CLAIM_FREE_INSPECTION', false),
    'warranty' => (bool) env('CLAIM_WARRANTY', false),
    'experience' => (bool) env('CLAIM_EXPERIENCE', false),
    'projects' => (bool) env('CLAIM_PROJECTS', false),

    // Wording used only when the matching flag is on. Edit to the confirmed values.
    'values' => [
        'experience' => ['value' => '20+', 'label' => 'години опит'],
        'projects' => ['value' => '1000+', 'label' => 'изпълнени проекта'],
        'warranty' => ['value' => '10–30', 'label' => 'години гаранция'],
        'free_inspection' => ['value' => 'Безплатен', 'label' => 'оглед и оферта'],
    ],
];
