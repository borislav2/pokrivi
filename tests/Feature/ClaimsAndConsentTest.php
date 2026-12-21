<?php

use App\Support\Claims;

$pages = ['/', '/about', '/contact', '/galeria', '/uslugi', '/uslugi/metalni-pokrivi', '/uslugi/smyana-na-keremidi', '/sitemap.xml'];
$forbidden = ['безплат', 'Безплат', 'гаранци', 'Гаранци', '20+', '1000+', '10–30', 'години опит'];

it('hides every unconfirmed claim everywhere by default', function (string $path) use ($forbidden) {
    expect(config('claims.free_inspection'))->toBeFalse()
        ->and(config('claims.warranty'))->toBeFalse()
        ->and(config('claims.experience'))->toBeFalse()
        ->and(config('claims.projects'))->toBeFalse();

    $html = $this->get($path)->assertOk()->getContent();
    foreach ($forbidden as $needle) {
        expect($html)->not->toContain($needle);
    }
})->with($pages);

it('hides the claims in the 404 and error pages too', function () use ($forbidden) {
    $html = $this->get('/neshto-si')->assertNotFound()->getContent();
    foreach ($forbidden as $needle) {
        expect($html)->not->toContain($needle);
    }
});

it('shows a claim only after its flag is switched on', function () {
    config(['claims.free_inspection' => true, 'claims.warranty' => true, 'claims.experience' => true, 'claims.projects' => true]);

    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('Безплатен оглед')->toContain('20+')->toContain('1000+')->toContain('Предлагате ли гаранция?');
});

it('builds the trust bar from verifiable facts only', function () {
    $items = Claims::trust();
    expect($items)->toHaveCount(4);
    $labels = array_column($items, 'label');
    expect($labels)->toContain('вида покривни услуги')->toContain('снимки от реални обекти');
    expect(collect($items)->firstWhere('label', 'вида покривни услуги')['value'])->toBe((string) count(config('site.services')));
});

it('ships no analytics, banner or tag loader unless an ID is configured', function () {
    config(['analytics.gtm_id' => null, 'analytics.ga4_id' => null]);

    $this->get('/')->assertOk()
        ->assertDontSee('consent-banner', false)
        ->assertDontSee('googletagmanager', false)
        ->assertDontSee('Настройки за бисквитки', false);
});

it('renders the consent banner (denied by default) but no Google script when an ID is configured', function () {
    config(['analytics.gtm_id' => 'GTM-ABC1234']);

    $html = $this->get('/')->assertOk()
        ->assertSee('id="consent-banner"', false)
        ->assertSee('data-consent="accept"', false)
        ->assertSee('data-consent="reject"', false)
        ->assertSee('data-consent="settings"', false)
        ->assertSee('data-consent="open"', false)
        ->assertSee("analytics_storage: 'denied'", false)
        ->getContent();

    // the container ID is only data for the script; no tag is loaded server-side
    expect($html)->not->toContain('googletagmanager.com');
});

it('ignores malformed analytics IDs read from the environment', function () {
    putenv("GTM_ID=GTM-X');alert(1)//");
    putenv('GA4_MEASUREMENT_ID=<script>');
    $cfg = require config_path('analytics.php');
    putenv('GTM_ID');
    putenv('GA4_MEASUREMENT_ID');

    expect($cfg['gtm_id'])->toBeNull()->and($cfg['ga4_id'])->toBeNull();
});
