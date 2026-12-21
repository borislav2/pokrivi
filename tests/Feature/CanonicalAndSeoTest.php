<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;

const CANON = 'https://pokrivi-burgas.eu';

function ldBlocks(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

    return array_map(fn ($json) => json_decode($json, true, 512, JSON_THROW_ON_ERROR), $m[1]);
}

// Static on purpose: datasets are evaluated before the application boots.
function allPaths(): array
{
    return ['/', '/uslugi', '/galeria', '/about', '/contact',
        '/uslugi/smyana-na-keremidi', '/uslugi/verandi-i-navesi', '/uslugi/izgrajdane-na-konstrukcii',
        '/uslugi/izolacia-i-hidroizolacia', '/uslugi/metalni-pokrivi', '/uslugi/besedki', '/uslugi/smiana-na-uluci', '/uslugi/otstranyavane-na-techove'];
}

/** GET without the test client's URL trimming (it strips trailing slashes). */
function rawGet(string $uri): TestResponse
{
    $kernel = app(Kernel::class);

    return TestResponse::fromBaseResponse(
        $kernel->handle(Request::create($uri, 'GET'))
    );
}

/* ---------- redirects (application-level safety net) ---------- */

it('301-redirects every non-canonical host/scheme combination in one hop, keeping path and query', function (string $from, string $to) {
    rawGet($from)->assertStatus(301)->assertHeader('Location', $to);
})->with([
    'http apex' => ['http://pokrivi-burgas.eu/uslugi?a=1&b=2', CANON.'/uslugi?a=1&b=2'],
    'http www' => ['http://www.pokrivi-burgas.eu/uslugi/besedki', CANON.'/uslugi/besedki'],
    'https www' => ['https://www.pokrivi-burgas.eu/galeria?utm_source=x', CANON.'/galeria?utm_source=x'],
    'old http' => ['http://pokrivi.online/about', CANON.'/about'],
    'old https' => ['https://pokrivi.online/', CANON.'/'],
    'old http www' => ['http://www.pokrivi.online/contact', CANON.'/contact'],
    'old https www' => ['https://www.pokrivi.online/uslugi/smiana-na-uluci?x=y', CANON.'/uslugi/smiana-na-uluci?x=y'],
    'old host + alias (no chain)' => ['https://pokrivi.online/za-nas', CANON.'/about'],
    'old host + wrong slug (no chain)' => ['http://www.pokrivi.online/uslugi/iglyazhdane-na-konstrukcii?a=1', CANON.'/uslugi/izgrajdane-na-konstrukcii?a=1'],
    'old host + trailing slash' => ['https://pokrivi.online/uslugi/', CANON.'/uslugi'],
    'canonical http + trailing slash' => ['http://pokrivi-burgas.eu/uslugi/besedki/?a=1', CANON.'/uslugi/besedki?a=1'],
    'old host + index.php path' => ['https://pokrivi.online/index.php/uslugi?a=1', CANON.'/uslugi?a=1'],
]);

it('redirects duplicate aliases on the canonical host', function (string $from, string $to) {
    rawGet(CANON.$from)->assertStatus(301)->assertHeader('Location', $to);
})->with([
    '/za-nas' => ['/za-nas', '/about'],
    '/kontakti' => ['/kontakti', '/contact'],
    '/kontakti?x=1' => ['/kontakti?x=1', '/contact?x=1'],
    '/index.php' => ['/index.php', '/'],
    '/index.php/' => ['/index.php/', '/'],
    '/index.php/uslugi' => ['/index.php/uslugi', '/uslugi'],
    '/index.php/uslugi/besedki?q=1' => ['/index.php/uslugi/besedki?q=1', '/uslugi/besedki?q=1'],
    'wrong slug' => ['/uslugi/iglyazhdane-na-konstrukcii', '/uslugi/izgrajdane-na-konstrukcii'],
    'trailing slash' => ['/uslugi/', '/uslugi'],
]);

it('serves canonical URLs and the correct slug without redirecting', function (string $path) {
    $this->get(CANON.$path)->assertOk();
})->with(fn () => allPaths());

it('does not create redirect chains or loops', function (string $start) {
    $url = $start;
    $hops = 0;
    while ($hops < 5) {
        $r = rawGet($url);
        if ($r->getStatusCode() !== 301) {
            break;
        }
        $url = $r->headers->get('Location');
        $hops++;
    }
    expect($hops)->toBeLessThanOrEqual(1)->and(rawGet($url)->getStatusCode())->toBe(200);
})->with([
    'http://www.pokrivi.online/za-nas',
    'https://pokrivi.online/index.php',
    'http://pokrivi-burgas.eu/kontakti/',
    'http://pokrivi-burgas.eu/index.php/uslugi/izolacia-i-hidroizolacia?x=1',
]);

it('keeps genuine 404s (no redirect to the homepage)', function () {
    $this->get(CANON.'/nesushtestvuva')->assertNotFound();
    $this->get('https://pokrivi.online/nesushtestvuva')->assertStatus(301)->assertHeader('Location', CANON.'/nesushtestvuva');
    $this->get(CANON.'/uslugi/nqma-takava')->assertNotFound();
});

it('never redirects POST/other methods and never touches unknown or local hosts', function () {
    $this->post('https://pokrivi.online/zapitvane', [])->assertStatus(302)->assertSessionHasErrors();   // handled by the app, not 301
    $this->get('http://localhost/uslugi')->assertOk();
    $this->get('http://127.0.0.1:8000/about')->assertOk();
    $this->get('http://localhost/za-nas')->assertStatus(301)->assertHeader('Location', '/about'); // path alias only, relative
});

it('does not reflect the request Host in redirects', function () {
    $r = $this->get('http://evil.example/za-nas');
    expect($r->headers->get('Location'))->toBe('/about');
});

/* ---------- canonical / OG / structured data ---------- */

it('uses the canonical origin for canonical, og:url and og:image on every page, without query parameters', function (string $path) {
    $html = $this->get(CANON.$path.'?utm_source=fb&gclid=abc')->assertOk()->getContent();
    $expected = CANON.($path === '/' ? '/' : $path);

    expect($html)->toContain('<link rel="canonical" href="'.$expected.'">')
        ->toContain('<meta property="og:url" content="'.$expected.'">')
        ->not->toContain('utm_source')->not->toContain('gclid')
        ->not->toContain('pokrivi.online')->not->toContain('localhost');
    preg_match('#og:image" content="([^"]+)"#', $html, $m);
    expect($m[1])->toStartWith(CANON.'/images/');
})->with(fn () => allPaths());

it('generates absolute internal links and assets on the canonical origin', function () {
    $html = $this->get(CANON.'/')->getContent();
    preg_match_all('#(?:href|src)="(https?://[^"]+)"#', $html, $m);
    $own = array_filter($m[1], fn ($u) => ! str_contains($u, 'fonts.bunny.net') && ! str_contains($u, 'creatiumlab.com'));

    expect($own)->not->toBeEmpty();
    foreach ($own as $url) {
        expect($url)->toStartWith(CANON);
    }
});

it('renders valid JSON-LD with real @context/@type keys on every page', function (string $path) {
    $blocks = ldBlocks($this->get(CANON.$path)->getContent());

    expect($blocks)->toHaveCount(1);
    $doc = $blocks[0];
    expect($doc['@context'])->toBe('https://schema.org');
    $types = array_column($doc['@graph'], '@type');
    expect($types)->toContain('RoofingContractor')->toContain('WebSite');

    $org = collect($doc['@graph'])->firstWhere('@type', 'RoofingContractor');
    expect($org['@id'])->toBe(CANON.'/#organization')
        ->and($org['telephone'])->toBe('+359879189217')
        ->and($org['url'])->toBe(CANON.'/');
    // Nothing unverified is invented.
    foreach (['aggregateRating', 'review', 'geo', 'openingHours', 'openingHoursSpecification', 'priceRange', 'foundingDate', 'sameAs'] as $forbidden) {
        expect($org)->not->toHaveKey($forbidden);
    }
    expect($org['address'])->not->toHaveKey('streetAddress');
    expect(json_encode($doc))->not->toContain('__contextArgs');
})->with(fn () => allPaths());

it('adds Service and BreadcrumbList only on service pages', function () {
    foreach (config('site.services') as $slug => $service) {
        $doc = ldBlocks($this->get(CANON."/uslugi/$slug")->getContent())[0];
        $graph = collect($doc['@graph']);

        $svc = $graph->firstWhere('@type', 'Service');
        expect($svc['name'])->toBe(config("service_pages.$slug.h1", $service['title']))
            ->and($svc['url'])->toBe(CANON."/uslugi/$slug")
            ->and($svc['provider']['@id'])->toBe(CANON.'/#organization');

        $crumbs = $graph->firstWhere('@type', 'BreadcrumbList')['itemListElement'];
        expect(array_column($crumbs, 'position'))->toBe([1, 2, 3])
            ->and(array_column($crumbs, 'item'))->toBe([CANON.'/', CANON.'/uslugi', CANON."/uslugi/$slug"]);
    }

    foreach (['/', '/about', '/contact'] as $path) {
        $types = array_column(ldBlocks($this->get(CANON.$path)->getContent())[0]['@graph'], '@type');
        expect($types)->not->toContain('Service')->not->toContain('BreadcrumbList');
    }
    foreach (['/uslugi', '/galeria'] as $path) {
        $types = array_column(ldBlocks($this->get(CANON.$path)->getContent())[0]['@graph'], '@type');
        expect($types)->not->toContain('Service')->toContain('BreadcrumbList');
    }
});

/* ---------- sitemap / robots ---------- */

it('serves a sitemap with exactly the canonical public pages and no lastmod', function () {
    $r = $this->get(CANON.'/sitemap.xml')->assertOk();
    expect($r->headers->get('Content-Type'))->toStartWith('application/xml');

    $xml = simplexml_load_string($r->getContent());
    expect($xml)->not->toBeFalse();
    $locs = array_map(fn ($u) => (string) $u->loc, iterator_to_array($xml->url, false));

    $expected = array_map(fn ($p) => CANON.$p, allPaths());
    expect($locs)->toEqualCanonicalizing($expected)->and($locs)->toHaveCount(13)->and(array_unique($locs))->toHaveCount(13);

    foreach ($locs as $loc) {
        expect($loc)->not->toContain('?');
    }
    foreach (['/za-nas', '/kontakti', '/index.php', '/zapitvane', '/blagodarim', 'iglyazhdane', 'pokrivi.online'] as $bad) {
        expect($r->getContent())->not->toContain($bad);
    }
    expect($r->getContent())->not->toContain('lastmod')->not->toContain('changefreq');
});

it('emits lastmod only for pages with a configured accurate date', function () {
    config(['site.lastmod' => ['/galeria' => '2026-11-24']]);
    $xml = $this->get(CANON.'/sitemap.xml')->getContent();

    expect(substr_count($xml, '<lastmod>'))->toBe(1)->and($xml)->toContain('<lastmod>2026-11-24</lastmod>');
});

it('declares the canonical sitemap in robots.txt and blocks nothing', function () {
    $body = $this->get(CANON.'/robots.txt')->assertOk()->getContent();

    expect($body)->toContain('Sitemap: '.CANON.'/sitemap.xml')->toContain('Allow: /')->not->toContain('Disallow');
});

it('keeps the confirmation and endpoints out of the sitemap and marks them noindex', function () {
    expect($this->get(CANON.'/sitemap.xml')->getContent())->not->toContain('blagodarim');
    $this->withSession(['inquiry_submitted' => true])->get('/blagodarim')->assertSee('noindex, nofollow', false);
});
