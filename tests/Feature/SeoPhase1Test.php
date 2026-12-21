<?php

use App\Support\Content;

const SEO = 'https://pokrivi-burgas.eu';

function seoPages(): array
{
    return array_map(fn ($s) => "/uslugi/$s", array_keys(config('site.services')));
}

function seoWords(string $html): int
{
    $html = preg_replace('#<(script|style|svg|form)\b.*?</\1>#s', '', $html);
    preg_match('#<main[^>]*>(.*?)</main>#s', $html, $m);
    $text = html_entity_decode(strip_tags(str_replace('>', '> ', $m[1] ?? $html)));

    return preg_match_all("/[\\p{L}\\p{N}'’-]+/u", $text);
}

it('has a page for each of the eight services, including leaks, in config, sitemap, nav and form', function () {
    expect(array_keys(config('site.services')))->toContain('otstranyavane-na-techove')->toHaveCount(8);
    $this->get('/uslugi/otstranyavane-na-techove')->assertOk()->assertSee('Откриване и отстраняване на течове от покрив в Бургас');
    $this->get('/sitemap.xml')->assertSee(SEO.'/uslugi/otstranyavane-na-techove', false);
    $this->get('/')->assertSee('/uslugi/otstranyavane-na-techove', false);
    $this->get('/contact')->assertSee('value="otstranyavane-na-techove"', false);
});

it('keeps all existing service URLs and redirects working', function () {
    foreach (['smyana-na-keremidi', 'izgrajdane-na-konstrukcii', 'izolacia-i-hidroizolacia', 'metalni-pokrivi', 'smiana-na-uluci', 'verandi-i-navesi', 'besedki'] as $slug) {
        $this->get("/uslugi/$slug")->assertOk();
    }
    $this->get('/uslugi/iglyazhdane-na-konstrukcii')->assertStatus(301);
});

it('gives each service page a unique title, description, H1 and canonical', function () {
    $titles = $descs = $h1s = [];
    foreach (seoPages() as $path) {
        $html = $this->get($path)->assertOk()->getContent();
        preg_match('#<title>(.*?)</title>#s', $html, $t);
        preg_match('#<meta name="description" content="(.*?)">#s', $html, $d);
        preg_match_all('#<h1[ >]#', $html, $h);
        preg_match('#<h1[^>]*>(.*?)</h1>#s', $html, $h1);

        expect($h[0])->toHaveCount(1);
        expect(mb_strlen(html_entity_decode($t[1])))->toBeLessThanOrEqual(70);
        expect(mb_strlen(html_entity_decode($d[1])))->toBeGreaterThan(80)->toBeLessThanOrEqual(175);
        expect($html)->toContain('<link rel="canonical" href="'.SEO.$path.'">');
        $titles[] = $t[1]; $descs[] = $d[1]; $h1s[] = trim($h1[1]);
    }
    expect(array_unique($titles))->toHaveCount(8)->and(array_unique($descs))->toHaveCount(8)->and(array_unique($h1s))->toHaveCount(8);
});

it('uses the requested primary phrase in each H1', function () {
    $expected = [
        'smyana-na-keremidi' => 'Смяна и пренареждане на керемиди в Бургас',
        'izgrajdane-na-konstrukcii' => 'Изграждане и ремонт на покривни конструкции в Бургас',
        'izolacia-i-hidroizolacia' => 'Хидроизолация на покриви в Бургас',
        'metalni-pokrivi' => 'Изграждане на метални покриви в Бургас',
        'smiana-na-uluci' => 'Монтаж и смяна на улуци в Бургас',
        'verandi-i-navesi' => 'Изграждане на дървени навеси и веранди в Бургас',
        'besedki' => 'Изграждане на дървени беседки в Бургас',
        'otstranyavane-na-techove' => 'Откриване и отстраняване на течове от покрив в Бургас',
    ];
    foreach ($expected as $slug => $h1) {
        expect(config("service_pages.$slug.h1"))->toBe($h1);
        $this->get("/uslugi/$slug")->assertSee("$h1</h1>", false);
    }
});

it('has the required content blocks, 4-6 FAQ items and contextual links on every service page', function () {
    foreach (config('site.services') as $slug => $service) {
        $page = config("service_pages.$slug");
        expect($page['sections'])->not->toBeEmpty();
        expect(count($page['faq']))->toBeGreaterThanOrEqual(4)->toBeLessThanOrEqual(6);
        expect(count($page['related']))->toBeGreaterThanOrEqual(3);

        $html = $this->get("/uslugi/$slug")->getContent();
        expect(substr_count($html, '<details class="card group'))->toBe(count($page['faq']));
        expect($html)->toContain('Свързани услуги')->toContain('tel:+359879189217');
        foreach ($page['related'] as [$rel]) {
            expect($html)->toContain(SEO.'/uslugi/'.$rel);
        }
        expect(seoWords($html))->toBeGreaterThan(450)->toBeLessThan(1100);
    }
});

it('does not publish unconfirmed claims, prices or fake social proof on service pages', function () {
    $banned = ['безплатен', 'безплатна', 'гаранци', 'денонощно', 'най-добр', 'лева', ' лв', '24/7', 'отзив', 'клиенти ни', 'години опит', 'сертифициран'];
    foreach (seoPages() as $path) {
        $text = mb_strtolower(strip_tags($this->get($path)->getContent()));
        foreach ($banned as $word) {
            expect($text)->not->toContain($word);
        }
    }
    $banned = ['безплатен', 'гаранци', 'най-добр'];
    $text = mb_strtolower(strip_tags($this->get('/')->getContent()));
    foreach ($banned as $word) {
        expect($text)->not->toContain($word);
    }
});

it('resolves every internal link markup and all internal hrefs return 200', function () {
    $seen = [];
    foreach (array_merge(['/', '/uslugi', '/galeria'], seoPages()) as $path) {
        $html = $this->get($path)->getContent();
        expect($html)->not->toContain('[[')->not->toContain(']]');
        preg_match_all('~href="('.preg_quote(SEO, '~').'[^"#]*)~', $html, $m);
        foreach ($m[1] as $url) {
            $seen[$url] = true;
        }
    }
    foreach (array_keys($seen) as $url) {
        if (str_contains($url, '/build/') || str_contains($url, '/images/') || str_contains($url, '/fonts/') || str_contains($url, 'favicon')) {
            continue;
        }
        $this->get($url)->assertStatus(in_array(parse_url($url, PHP_URL_PATH), ['/zapitvane'], true) ? 405 : 200);
    }
    expect(count($seen))->toBeGreaterThan(10);
});

it('puts the corrected, useful text on the home page', function () {
    $r = $this->get('/')->assertOk();
    $r->assertSee('<title>Ремонт на покриви в Бургас | Покриви Бургас</title>', false);
    $r->assertSee('Какъв ремонт на покрив ви трябва?')->assertSee('на око')->assertDontSee('на ока');
    expect(substr_count($r->getContent(), '<h1'))->toBe(1);
    $r->assertSee('Ремонт на покриви<br>в Бургас', false);
    expect(config('site.faq'))->not->toBeEmpty();
    foreach (config('site.faq') as $item) {
        expect($item['a'])->not->toContain('на ока');
    }
});

it('adds the free inspection to the home title only when confirmed', function () {
    $this->get('/')->assertDontSee('Безплатен оглед и оферта –');
    config(['claims.free_inspection' => true]);
    $this->get('/')->assertSee('Безплатен оглед и оферта –');
});

it('has a specific alt text for every photo and never stuffs the city into it', function () {
    $keys = [];
    foreach (config('gallery') as $cat) {
        $keys = array_merge($keys, array_keys($cat['images']));
    }
    expect($keys)->toHaveCount(90);
    $alts = [];
    foreach ($keys as $key) {
        $alt = config("image_alts.$key");
        expect($alt)->toBeString()->not->toBeEmpty();
        expect(mb_strlen($alt))->toBeLessThanOrEqual(110);
        expect($alt)->not->toContain('Бургас')->not->toContain('Варна');
        $alts[] = $alt;
        expect(Content::alt($key))->toBe($alt);
    }
    expect(Content::alt('keremidi-99'))->toBe('Керемиди');

    $html = $this->get('/galeria')->getContent();
    expect($html)->toContain('alt="Къща с нов червен покрив и комин"');
    preg_match_all('#<img [^>]*src="[^"]*/images/(?:[a-z]+-\d\d)\.jpg"[^>]*alt="([^"]*)"#', $html, $m);
    // 90 content photos with real alt text; the only empty alt is the decorative CTA background.
    $content = array_values(array_filter($m[1], fn ($a) => $a !== ''));
    expect($content)->toHaveCount(90)->and(count($m[1]) - count($content))->toBeLessThanOrEqual(1);
    foreach ($content as $alt) {
        expect($alt)->not->toContain('Бургас');
    }
});

it('links gallery categories to their services', function () {
    $html = $this->get('/galeria')->assertOk()->getContent();
    foreach (config('gallery') as $cat) {
        if (! empty($cat['service'])) {
            expect($html)->toContain(SEO.'/uslugi/'.$cat['service']);
        }
    }
    expect($html)->toContain(SEO.'/uslugi/otstranyavane-na-techove');
});

it('keeps WebP srcset, lazy loading and dimensions on photos', function () {
    $html = $this->get('/uslugi/smyana-na-keremidi')->getContent();
    expect($html)->toContain('type="image/webp"')->toContain('srcset=')->toContain('loading="lazy"')->toContain('fetchpriority="high"');
    preg_match_all('#<img [^>]*>#', $html, $imgs);
    foreach ($imgs[0] as $img) {
        if (str_contains($img, '/images/keremidi-') || str_contains($img, '/images/obekti-')) {
            expect($img)->toContain('width=')->toContain('height=');
        }
    }
});

it('emits valid JSON-LD with service, breadcrumb, website, image and no invented data', function () {
    foreach (seoPages() as $path) {
        $html = $this->get($path)->getContent();
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        expect($m[1])->toHaveCount(1);
        $doc = json_decode($m[1][0], true, 512, JSON_THROW_ON_ERROR);
        $graph = collect($doc['@graph']);
        $types = $graph->pluck('@type')->all();
        expect($types)->toContain('RoofingContractor')->toContain('WebSite')->toContain('Service')->toContain('WebPage')->toContain('BreadcrumbList');

        $svc = $graph->firstWhere('@type', 'Service');
        expect($svc['image']['@type'])->toBe('ImageObject')->and($svc['image']['caption'])->not->toBeEmpty();
        $ids = $graph->pluck('@id')->filter()->all();
        expect($ids)->toHaveCount(count(array_unique($ids)));

        $encoded = json_encode($doc, JSON_UNESCAPED_UNICODE);
        foreach (['aggregateRating', 'review', 'streetAddress', 'geo', 'priceRange', 'openingHours', 'FAQPage'] as $bad) {
            expect($encoded)->not->toContain($bad);
        }
    }
    $org = collect(json_decode(preg_replace('#.*<script type="application/ld\+json">(.*?)</script>.*#s', '$1', $this->get('/')->getContent()), true)['@graph'])->firstWhere('@type', 'RoofingContractor');
    expect(array_column($org['areaServed'], 'name'))->toContain('Бургас')->toContain('Созопол');
});

it('does not touch tracking, consent or the inquiry form on the new page', function () {
    $html = $this->get('/uslugi/otstranyavane-na-techove')->getContent();
    expect($html)->toContain('data-service="otstranyavane-na-techove"')->toContain('/contact?usluga=otstranyavane-na-techove#inquiry');
    $this->get('/contact?usluga=otstranyavane-na-techove')->assertSee('value="otstranyavane-na-techove" selected', false);
});
