<?php

use App\Support\Sitemap;

/*
| Structural checks of docs/gtm-container.json against the real implementation.
| This validates JSON, internal references and event/parameter names only - it
| does NOT prove that Google Tag Manager accepts the import (not tested in GTM).
*/

function gtm(): array
{
    return json_decode(file_get_contents(base_path('docs/gtm-container.json')), true, 512, JSON_THROW_ON_ERROR)['containerVersion'];
}

const GTM_EVENTS = ['phone_click', 'quote_click', 'form_start', 'form_error', 'gallery_open', 'service_view', 'generate_lead'];

it('is valid JSON for the configured container with a Google tag and the correct measurement ID', function () {
    $c = gtm();
    expect($c['container']['publicId'])->toBe('GTM-KTBCZ9KV');

    $const = collect($c['variable'])->firstWhere('name', 'GA4 Measurement ID');
    expect($const['type'])->toBe('c')->and($const['parameter'][0]['value'])->toBe('G-J9N9DSD24E');

    $google = collect($c['tag'])->firstWhere('type', 'googtag');
    expect($google['parameter'][0]['value'])->toBe('{{GA4 Measurement ID}}');
});

it('has a custom-event trigger and a GA4 event tag for each of the seven events', function () {
    $c = gtm();
    $triggerEvents = collect($c['trigger'])->where('type', 'CUSTOM_EVENT')
        ->map(fn ($t) => $t['customEventFilter'][0]['parameter'][1]['value'])->all();
    $tagEvents = collect($c['tag'])->where('type', 'gaawe')
        ->map(fn ($t) => collect($t['parameter'])->firstWhere('key', 'eventName')['value'])->all();

    expect($triggerEvents)->toEqualCanonicalizing(GTM_EVENTS)->and($tagEvents)->toEqualCanonicalizing(GTM_EVENTS);
});

it('has no dangling references and no duplicate IDs', function () {
    $c = gtm();
    $names = array_column($c['variable'], 'name');
    preg_match_all('/\{\{([^}]+)\}\}/', json_encode($c), $m);
    foreach (array_unique($m[1]) as $ref) {
        expect(in_array($ref, [...$names, '_event'], true))->toBeTrue("unknown variable {{{$ref}}}");
    }
    $triggerIds = array_column($c['trigger'], 'triggerId');
    foreach ($c['tag'] as $tag) {
        expect(array_diff($tag['firingTriggerId'], $triggerIds))->toBeEmpty();
    }
    foreach (['tag' => 'tagId', 'trigger' => 'triggerId', 'variable' => 'variableId'] as $k => $id) {
        expect(array_column($c[$k], $id))->toBe(array_values(array_unique(array_column($c[$k], $id))));
    }
});

it('uses only the parameter names the site really pushes and no personal data', function () {
    $allowed = ['page', 'service', 'position', 'fields'];
    $c = gtm();
    foreach ($c['variable'] as $v) {
        if ($v['type'] === 'v') {
            $name = collect($v['parameter'])->firstWhere('key', 'name')['value'];
            expect($allowed)->toContain($name);
        }
    }
    foreach (collect($c['tag'])->where('type', 'gaawe') as $tag) {
        foreach (collect($tag['parameter'])->firstWhere('key', 'eventSettingsTable')['list'] as $p) {
            expect($allowed)->toContain($p['map'][0]['value']);
        }
    }
    // every tag additionally requires analytics_storage consent
    foreach ($c['tag'] as $tag) {
        expect($tag['consentSettings']['consentStatus'])->toBe('NEEDED');
    }
    expect(strtolower(json_encode($c)))->not->toContain('phone"')->not->toContain('email')->not->toContain('name":"message');
});

it('matches the events and parameter names used in the site code', function () {
    $js = file_get_contents(resource_path('js/app.js'));
    foreach (['form_start', 'form_error', 'gallery_open', 'service_view', 'generate_lead'] as $ev) {
        expect($js)->toContain("'$ev'");
    }
    expect($js)->toContain("var data = { event: name, page: body.dataset.page || '', service: body.dataset.service || '' }")
        ->toContain('data[k] = params[k]')->toContain('position:')->toContain('fields:');

    // every data-track value used in templates is a known event
    $used = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'))) as $f) {
        if ($f->isFile()) {
            preg_match_all('/data-track="([a-z_]+)"/', file_get_contents($f->getPathname()), $m);
            $used = array_merge($used, $m[1]);
        }
    }
    expect(array_diff(array_unique($used), GTM_EVENTS))->toBeEmpty()
        ->and(array_unique($used))->toContain('phone_click')->toContain('quote_click');
});

it('keeps GA4 out of Laravel when GTM is the only integration', function () {
    expect(config('analytics.ga4_id'))->toBeNull();
    config(['analytics.gtm_id' => 'GTM-KTBCZ9KV', 'analytics.ga4_id' => null]);

    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('GTM-KTBCZ9KV')->not->toContain('G-J9N9DSD24E')->not->toContain('googletagmanager.com');
});

it('links the privacy and cookie policies from footer, banner and form', function () {
    config(['analytics.gtm_id' => 'GTM-KTBCZ9KV', 'inquiries.enabled' => true]);

    $home = $this->get('/')->assertOk()->getContent();
    expect(substr_count($home, 'href="'.route('privacy').'"'))->toBeGreaterThanOrEqual(2) // footer + banner
        ->and(substr_count($home, 'href="'.route('cookies').'"'))->toBeGreaterThanOrEqual(2);
    $this->get('/contact')->assertOk()->assertSee('href="'.route('privacy').'"', false);
});

it('serves the policy drafts as noindex with visible confirmation markers until confirmed', function () {
    expect(config('legal.confirmed'))->toBeFalse();
    foreach (['/poveritelnost', '/biskvitki'] as $path) {
        $this->get($path)->assertOk()->assertSee('noindex', false)->assertSee('ЧЕРНОВА')->assertSee('ДА СЕ ПОТВЪРДИ');
    }
    config(['legal.confirmed' => true]);
    $this->get('/poveritelnost')->assertOk()->assertDontSee('ЧЕРНОВА')->assertDontSee('noindex', false);
    expect(Sitemap::xml())->not->toContain('poveritelnost');
});

it('offers a way to change or withdraw consent on the cookie page when analytics is configured', function () {
    config(['analytics.gtm_id' => 'GTM-KTBCZ9KV']);
    $this->get('/biskvitki')->assertOk()->assertSee('data-consent="open"', false)->assertSee('Настройки за бисквитки');
});
