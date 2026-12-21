<?php

use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
    Storage::fake('local');
    RateLimiter::clear('inquiries');
});

function leadPayload(array $o = []): array
{
    return array_merge([
        'submission_token' => (string) Str::uuid(),
        'phone' => '0881234567',
        'service' => 'metalni-pokrivi',
        'consent' => '1',
        'company_website' => '',
    ], $o);
}

it('marks a newly stored inquiry as a lead on the one-shot thank-you page', function () {
    $this->post('/zapitvane', leadPayload())->assertRedirect(route('inquiry.thanks'));

    $this->get('/blagodarim')->assertOk()->assertSee('data-lead="1"', false);
});

it('does not count a direct visit or a refresh of the thank-you page', function () {
    $this->get('/blagodarim')->assertRedirect(route('contact'));

    $this->post('/zapitvane', leadPayload());
    $this->get('/blagodarim')->assertOk();                      // first view (flash)
    $this->get('/blagodarim')->assertRedirect(route('contact')); // refresh
});

it('does not count honeypot hits or duplicate submissions as leads', function () {
    $this->post('/zapitvane', leadPayload(['company_website' => 'http://spam.test']));
    $this->get('/blagodarim')->assertOk()->assertSee('data-lead="0"', false);
    expect(Inquiry::count())->toBe(0);

    $token = (string) Str::uuid();
    $this->post('/zapitvane', leadPayload(['submission_token' => $token]));
    $this->get('/blagodarim');
    $this->post('/zapitvane', leadPayload(['submission_token' => $token]));
    $this->get('/blagodarim')->assertOk()->assertSee('data-lead="0"', false);
    expect(Inquiry::count())->toBe(1);
});

it('never reaches the thank-you page on validation errors and lists only field names', function () {
    $this->from('/contact')->post('/zapitvane', leadPayload(['phone' => 'abc']))
        ->assertRedirect('/contact')->assertSessionHasErrors('phone');

    $this->followingRedirects()->from('/contact')->post('/zapitvane', leadPayload(['phone' => 'abc', 'name' => 'Секретно Име']))
        ->assertSee('data-fields="phone"', false)->assertDontSee('data-lead', false);
});

it('keeps nothing and shows a phone fallback when the database write fails', function () {
    Inquiry::creating(function () {
        throw new RuntimeException('db down');
    });

    $photo = UploadedFile::fake()->image('a.jpg', 300, 300);
    $this->from('/contact')->post('/zapitvane', leadPayload(['photos' => [$photo]]))
        ->assertRedirect('/contact')->assertSessionHasErrors('form');

    expect(Storage::disk('local')->allFiles())->toBeEmpty();
    $this->get('/blagodarim')->assertRedirect(route('contact'));
    Mail::assertNothingSent();
});

it('keeps the contact page usable with phone and e-mail while the form is disabled', function () {
    config(['inquiries.enabled' => false]);

    $this->get('/contact')->assertOk()
        ->assertSee('id="inquiry"', false)
        ->assertSee('tel:+359879189217', false)
        ->assertSee('mailto:', false)
        ->assertDontSee('name="submission_token"', false);
    $this->post('/zapitvane', leadPayload())->assertNotFound();
    $this->get('/blagodarim')->assertNotFound();

    // every "request inspection" button points at the contact page anchor that exists
    $html = $this->get('/')->getContent();
    preg_match_all('#href="([^"]*)"[^>]*data-track="quote_click"#', $html, $m);
    expect($m[1])->not->toBeEmpty();
    foreach ($m[1] as $href) {
        expect($href)->toEndWith('/contact#inquiry');
    }
});

it('reports readiness problems with inquiries:check without exposing secrets', function () {
    config(['inquiries.notify_to' => null, 'mail.default' => 'log', 'mail.mailers.smtp.password' => 'TOP-SECRET-VALUE']);

    $this->artisan('inquiries:check')
        ->expectsOutputToContain('FAIL')
        ->doesntExpectOutputToContain('TOP-SECRET-VALUE')
        ->assertFailed();
});
