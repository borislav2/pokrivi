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

    $home = $this->get('/')->assertOk()->getContent();
    $about = $this->get('/about')->assertOk()->getContent();
    expect($home)->toContain('Безплатно, при вас')->toContain('Предлагате ли гаранция?');
    expect($about)->toContain('20+')->toContain('1000+');
});

it('shows four plain benefits instead of statistics', function () {
    $items = Claims::benefits();
    expect($items)->toHaveCount(4)
        ->and(array_column($items, 'title'))->toBe(['Оглед на място', 'Индивидуална оферта', 'Бургас и региона', 'Реални обекти']);
    $this->get('/')->assertOk()->assertSee('Оглед на място')->assertDontSee('90+')->assertDontSee('снимки от реални обекти');
});

it('keeps the team section hidden until a real photo exists', function () {
    expect(file_exists(public_path('images/team.jpg')))->toBeFalse();
    $this->get('/')->assertOk()->assertDontSee('Кой стои зад');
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
    $keys = ['GTM_ID' => "GTM-X');alert(1)//", 'GA4_MEASUREMENT_ID' => '<script>'];
    $old = [];
    foreach ($keys as $k => $v) {
        $old[$k] = [$_ENV[$k] ?? null, $_SERVER[$k] ?? null];
        putenv("$k=$v");
        $_ENV[$k] = $_SERVER[$k] = $v;
    }
    $cfg = require config_path('analytics.php');
    foreach ($keys as $k => $v) {
        putenv($k);
        $old[$k][0] === null ? ($_ENV[$k] = '') : ($_ENV[$k] = $old[$k][0]);
        $old[$k][1] === null ? ($_SERVER[$k] = '') : ($_SERVER[$k] = $old[$k][1]);
    }

    expect($cfg['gtm_id'])->toBeNull()->and($cfg['ga4_id'])->toBeNull();
});
