<?php

use App\Mail\InquiryReceived;
use App\Models\Inquiry;
use App\Models\InquiryPhoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
    Storage::fake('local');
    RateLimiter::clear('inquiries');
});

function payload(array $overrides = []): array
{
    return array_merge([
        'submission_token' => (string) Str::uuid(),
        'name' => 'Иван',
        'phone' => '+359 88 123 4567',
        'location' => 'Бургас',
        'service' => 'smyana-na-keremidi',
        'urgency' => 'yes',
        'message' => 'Тече при комина.',
        'consent' => '1',
        'source_page' => '/uslugi/smyana-na-keremidi?utm_source=x',
        'company_website' => '',
    ], $overrides);
}

it('stores a valid inquiry, mails the configured owner and shows the confirmation once', function () {
    $response = $this->post('/zapitvane', payload());

    $response->assertRedirect(route('inquiry.thanks'));
    $inquiry = Inquiry::sole();
    expect($inquiry)->phone->toBe('+359 88 123 4567')
        ->service->toBe('Смяна на керемиди')
        ->urgency->toBe('yes')
        ->status->toBe('new')
        ->notification_status->toBe('sent')
        ->source_page->toBe('/uslugi/smyana-na-keremidi');

    Mail::assertSent(InquiryReceived::class, fn ($m) => $m->hasTo('owner@example.test') && count($m->to) === 1 && ! $m->hasBcc('x@y.z'));

    // The confirmation renders right after submission, with noindex...
    $page = $this->get('/blagodarim');
    $page->assertOk()->assertSee('noindex, nofollow', false)->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    // ...but a refresh or a direct visit is not a confirmation.
    $this->get('/blagodarim')->assertRedirect(route('contact'));
});

it('accepts a minimal inquiry with only phone and service', function () {
    $this->post('/zapitvane', payload(['name' => '', 'location' => '', 'message' => '', 'urgency' => null]))
        ->assertRedirect(route('inquiry.thanks'));

    expect(Inquiry::sole())->name->toBeNull()->location->toBeNull()->message->toBeNull()->urgency->toBe('unknown');
});

it('rejects invalid submissions without saving or mailing', function (array $override, string $field) {
    $this->from('/contact')->post('/zapitvane', payload($override))->assertSessionHasErrors($field);

    expect(Inquiry::count())->toBe(0);
    Mail::assertNothingSent();
})->with([
    'missing phone' => [['phone' => ''], 'phone'],
    'garbage phone' => [['phone' => 'abc'], 'phone'],
    'too few digits' => [['phone' => '12 34'], 'phone'],
    'missing service' => [['service' => ''], 'service'],
    'unknown service' => [['service' => 'hack'], 'service'],
    'bad urgency' => [['urgency' => 'maybe'], 'urgency'],
    'no consent' => [['consent' => null], 'consent'],
    'bad token' => [['submission_token' => 'nope'], 'submission_token'],
    'message too long' => [['message' => str_repeat('а', 2001)], 'message'],
]);

it('accepts the "other / unsure" service', function () {
    $this->post('/zapitvane', payload(['service' => 'drugo']))->assertRedirect(route('inquiry.thanks'));
    expect(Inquiry::sole()->service)->toBe('Не съм сигурен каква услуга ми трябва');
});

it('sanitises source_page and stores no tracking parameters', function () {
    $this->post('/zapitvane', payload(['source_page' => 'https://evil.example/x?gclid=1']))->assertRedirect();
    expect(Inquiry::sole()->source_page)->toBeNull();                       // absolute URLs are not accepted
    expect(Schema::hasColumn('inquiries', 'gclid'))->toBeFalse();
});

it('stores up to five photos on the private disk under random names', function () {
    $files = [
        UploadedFile::fake()->image('moy-pokriv.jpg', 800, 600)->size(200),
        UploadedFile::fake()->image('b.png', 400, 400),
        UploadedFile::fake()->image('c.webp', 400, 400),
        UploadedFile::fake()->image('d.jpg', 400, 400),
        UploadedFile::fake()->image('e.jpg', 400, 400),
    ];

    $this->post('/zapitvane', payload(['photos' => $files]))->assertRedirect(route('inquiry.thanks'));

    $photos = InquiryPhoto::all();
    expect($photos)->toHaveCount(5);
    foreach ($photos as $photo) {
        Storage::disk('local')->assertExists($photo->path);
        expect($photo->path)->toStartWith('inquiries/')->not->toContain('moy-pokriv');
        expect(basename($photo->path))->toMatch('/^[A-Za-z0-9]{40}\.(jpg|jpeg|png|webp)$/');
        Storage::disk('public')->assertMissing($photo->path);
    }
});

it('rejects invalid files', function (array $files) {
    $this->from('/contact')->post('/zapitvane', payload(['photos' => $files]))->assertSessionHasErrors();
    expect(Inquiry::count())->toBe(0);
})->with([
    'text renamed to jpg' => [fn () => [UploadedFile::fake()->createWithContent('x.jpg', 'not an image at all')]],
    'svg' => [fn () => [UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')]],
    'php script' => [fn () => [UploadedFile::fake()->createWithContent('x.php', '<?php echo 1;')]],
    'six photos' => [fn () => array_map(fn ($i) => UploadedFile::fake()->image("p$i.jpg", 200, 200), [1, 2, 3, 4, 5, 6])],
    'oversized (>5MB)' => [fn () => [UploadedFile::fake()->image('big.jpg', 300, 300)->size(5121)]],
    'too many pixels' => [fn () => [UploadedFile::fake()->image('wide.jpg', 10001, 120)]],
    'too small' => [fn () => [UploadedFile::fake()->image('tiny.jpg', 20, 20)]],
]);

it('keeps photos private: only signed, unexpired links work', function () {
    $this->post('/zapitvane', payload(['photos' => [UploadedFile::fake()->image('a.jpg', 300, 300)]]));
    $photo = InquiryPhoto::sole();

    $this->get(route('inquiries.photo', $photo))->assertForbidden();                        // unsigned
    $this->get(route('inquiries.photo', $photo).'?signature=x')->assertForbidden();

    $ok = $this->get(URL::temporarySignedRoute('inquiries.photo', now()->addHour(), ['photo' => $photo->id]));
    $ok->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    $expired = URL::temporarySignedRoute('inquiries.photo', now()->addMinute(), ['photo' => $photo->id]);
    $this->travel(2)->minutes();
    $this->get($expired)->assertForbidden();
});

it('puts expiring signed photo links (not attachments) in the e-mail', function () {
    $this->post('/zapitvane', payload(['photos' => [UploadedFile::fake()->image('a.jpg', 300, 300)]]));

    Mail::assertSent(InquiryReceived::class, function (InquiryReceived $m) {
        $html = $m->render();

        return str_contains($html, 'signature=') && str_contains($html, 'expires=') && count($m->attachments) === 0;
    });
});

it('does not create a second inquiry or mail for a repeated submission token', function () {
    $data = payload();
    $this->post('/zapitvane', $data)->assertRedirect(route('inquiry.thanks'));
    $this->post('/zapitvane', $data)->assertRedirect(route('inquiry.thanks'));

    expect(Inquiry::count())->toBe(1);
    Mail::assertSent(InquiryReceived::class, 1);
});

it('silently drops honeypot submissions', function () {
    $this->post('/zapitvane', payload(['company_website' => 'http://spam.example']))->assertRedirect(route('inquiry.thanks'));
    expect(Inquiry::count())->toBe(0);
    Mail::assertNothingSent();
});

it('keeps the inquiry and records the failure when e-mail delivery fails', function () {
    Mail::swap(new MailManager(app())); // a real manager instead of the fake
    config(['mail.default' => 'broken', 'mail.mailers.broken' => ['transport' => 'broken']]);
    Mail::extend('broken', fn () => new class implements TransportInterface
    {
        public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
        {
            throw new RuntimeException('smtp down: secret-host.example');
        }

        public function __toString(): string
        {
            return 'broken://';
        }
    });
    Log::spy();

    $this->post('/zapitvane', payload())->assertRedirect(route('inquiry.thanks'));

    $inquiry = Inquiry::sole();
    expect($inquiry->notification_status)->toBe('failed');
    Log::shouldHaveReceived('warning')->withArgs(function ($message, $context = []) {
        return $context === ['inquiry_id' => 1, 'exception' => RuntimeException::class]
            && ! str_contains(json_encode($context), '359');
    });
});

it('retries failed notifications with inquiries:notify and can list saved inquiries', function () {
    $inquiry = Inquiry::create([
        'phone' => '0881234567', 'service' => 'Смяна на керемиди', 'urgency' => 'unknown', 'status' => 'new',
        'notification_status' => 'failed', 'submission_token' => (string) Str::uuid(),
    ]);

    Artisan::call('inquiries:list', ['--csv' => true]);
    expect(Artisan::output())->toContain('0881234567');

    $this->artisan('inquiries:notify')->assertSuccessful();

    expect($inquiry->fresh()->notification_status)->toBe('sent');
    Mail::assertSent(InquiryReceived::class, 1);
});

it('refuses to send when no recipient is configured but still keeps the inquiry', function () {
    config(['inquiries.notify_to' => null]);

    $this->post('/zapitvane', payload())->assertRedirect(route('inquiry.thanks'));

    expect(Inquiry::sole()->notification_status)->toBe('failed');
    Mail::assertNothingSent();
});

it('prunes photos past the retention period', function () {
    $this->post('/zapitvane', payload(['photos' => [UploadedFile::fake()->image('a.jpg', 300, 300)]]));
    $photo = InquiryPhoto::sole();

    $this->artisan('inquiries:prune-photos')->assertSuccessful();
    Storage::disk('local')->assertExists($photo->path);

    $this->travel(config('inquiries.photos.retention_days') + 1)->days();
    $this->artisan('inquiries:prune-photos')->assertSuccessful();

    Storage::disk('local')->assertMissing($photo->path);
    expect(InquiryPhoto::count())->toBe(0)->and(Inquiry::count())->toBe(1);
});

it('rate limits repeated submissions per IP', function () {
    foreach (range(1, 3) as $i) {
        $this->post('/zapitvane', payload())->assertRedirect(route('inquiry.thanks'));
    }

    $this->post('/zapitvane', payload(['submission_token' => (string) Str::uuid()]))
        ->assertRedirect(route('contact'))->assertSessionHasErrors('form');
});

it('is off (404) when the feature flag is disabled', function () {
    config(['inquiries.enabled' => false]);

    $this->post('/zapitvane', payload())->assertNotFound();
    $this->get('/blagodarim')->assertNotFound();
    expect(Inquiry::count())->toBe(0);

    $this->get('/contact')->assertOk()->assertDontSee('name="submission_token"', false)->assertSee('tel:+359879189217', false);
});

it('renders the form with CSRF, honeypot, camera input and a preselected service', function () {
    $html = $this->get('/contact?usluga=metalni-pokrivi')->assertOk()->getContent();

    expect($html)->toContain('Заявете оглед на покрива')
        ->toContain('name="_token"')
        ->toContain('name="company_website"')
        ->toContain('capture="environment"')
        ->toContain('<option value="metalni-pokrivi" selected>')
        ->toContain('<option value="drugo"');

    expect(Route::getRoutes()->getByName('inquiries.store')->gatherMiddleware())->toContain('web');
    $this->get('/contact?usluga=nope')->assertOk()->assertDontSee('value="nope"', false);
});

it('links service pages to the form with the service preselected', function () {
    $this->get('/uslugi/besedki')->assertSee('/contact?usluga=besedki#inquiry', false);
});
