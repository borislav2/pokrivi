<?php

use App\Mail\InquiryReceived;
use App\Models\Inquiry;
use App\Support\RuntimeInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
    Storage::fake('local');
    RateLimiter::clear('inquiries');
    config(['inquiries.rate_limit.per_minute' => 100, 'inquiries.rate_limit.per_hour' => 100]);
});

function pipelinePayload(array $o = []): array
{
    return array_merge([
        'submission_token' => (string) Str::uuid(),
        'name' => 'Секретно Име',
        'phone' => '0881234567',
        'service' => 'metalni-pokrivi',
        'message' => 'ТАЙНО СЪОБЩЕНИЕ за покрива',
        'consent' => '1',
        'hp_note' => '',
    ], $o);
}

/** Captures every Log call made while the callback runs. */
function captureLogs(Closure $run): array
{
    $calls = [];
    Log::shouldReceive('log')->andReturnUsing(function ($level, $msg, $ctx = []) use (&$calls) {
        $calls[] = [$level, $msg, $ctx];
    });
    Log::shouldReceive('info', 'warning', 'error', 'debug', 'notice')->andReturnUsing(function ($msg, $ctx = []) use (&$calls) {
        $calls[] = ['x', $msg, $ctx];
    });
    $run();

    return $calls;
}

// ---- Root cause regression: honeypot must not be an autofill target --------------------------

it('uses a honeypot that browsers do not autofill, and never the old company/website name', function () {
    $html = $this->get('/contact')->assertOk()->getContent();

    expect($html)->not->toContain('company_website');
    preg_match('#<input[^>]*name="hp_note"[^>]*>#', $html, $m);
    expect($m)->not->toBeEmpty()
        ->and($m[0])->toContain('autocomplete="off"')->toContain('data-lpignore')->toContain('data-1p-ignore')->toContain('tabindex="-1"');

    // no honeypot (or any hidden text field) is named like something a browser fills from a profile
    preg_match_all('#<input[^>]*type="text"[^>]*name="([^"]+)"#', $html, $names);
    foreach ($names[1] as $name) {
        if ($name === 'hp_note') {
            expect(preg_match('/company|website|url|site|mail|phone|name|address|city/i', $name))->toBe(0);
        }
    }
});

it('saves and mails a real submission whose honeypot is empty', function () {
    $this->post('/zapitvane', pipelinePayload())->assertRedirect(route('inquiry.thanks'));

    expect(Inquiry::count())->toBe(1);
    Mail::assertSent(InquiryReceived::class, 1);
});

it('does not treat the previous honeypot name as spam any more (stale form fields are ignored)', function () {
    $this->post('/zapitvane', pipelinePayload(['company_website' => 'Autofilled Ltd']))->assertRedirect(route('inquiry.thanks'));

    expect(Inquiry::count())->toBe(1);
});

it('still rejects bots that fill the honeypot: fake success, nothing stored, never a lead, always logged', function () {
    $logs = captureLogs(function () {
        $this->post('/zapitvane', pipelinePayload(['hp_note' => 'http://spam.test']))->assertRedirect(route('inquiry.thanks'));
    });

    expect(Inquiry::count())->toBe(0);
    Mail::assertNothingSent();
    $this->get('/blagodarim')->assertOk()->assertSee('data-lead="0"', false)->assertDontSee('data-lead="1"', false);

    // recorded even with INQUIRY_DEBUG off, and without personal data
    $spam = collect($logs)->first(fn ($c) => $c[1] === 'inquiry_spam_rejected');
    expect($spam)->not->toBeNull();
    expect(json_encode($logs))->not->toContain('Секретно')->not->toContain('0881234567')->not->toContain('spam.test');
});

it('only a really stored inquiry produces data-lead=1', function () {
    $this->post('/zapitvane', pipelinePayload());
    $this->get('/blagodarim')->assertSee('data-lead="1"', false);
    expect(Inquiry::count())->toBe(1);

    // fake success paths: honeypot and duplicate token
    $token = (string) Str::uuid();
    $this->post('/zapitvane', pipelinePayload(['submission_token' => $token]));
    $this->get('/blagodarim');
    $this->post('/zapitvane', pipelinePayload(['submission_token' => $token]));
    $this->get('/blagodarim')->assertSee('data-lead="0"', false);
    $this->post('/zapitvane', pipelinePayload(['hp_note' => 'x']));
    $this->get('/blagodarim')->assertSee('data-lead="0"', false);
    expect(Inquiry::count())->toBe(2);
});

// ---- INQUIRY_DEBUG -----------------------------------------------------------------------------

it('writes no stage logs by default', function () {
    expect(config('inquiries.debug'))->toBeFalse();

    $logs = captureLogs(fn () => $this->post('/zapitvane', pipelinePayload())->assertRedirect(route('inquiry.thanks')));

    expect(collect($logs)->pluck(1)->filter(fn ($m) => str_starts_with((string) $m, 'inquiry_')))->toBeEmpty();
});

it('logs every stage of a successful submission in order, without personal data', function () {
    config(['inquiries.debug' => true]);
    $token = (string) Str::uuid();

    $logs = captureLogs(fn () => $this->post('/zapitvane', pipelinePayload(['submission_token' => $token]))->assertRedirect(route('inquiry.thanks')));

    $stages = collect($logs)->pluck(1)->filter(fn ($m) => str_starts_with((string) $m, 'inquiry_'))->values()->all();
    expect($stages)->toBe([
        'inquiry_received', 'inquiry_validation_passed', 'inquiry_database_saved',
        'inquiry_notification_started', 'inquiry_notification_sent',
    ]);

    $dump = json_encode($logs, JSON_UNESCAPED_UNICODE);
    foreach (['Секретно', '0881234567', 'ТАЙНО', $token, 'owner@example.test', 'metalni-pokrivi'] as $secret) {
        expect($dump)->not->toContain($secret);
    }
});

it('logs spam, duplicate, validation and mail failure stages', function () {
    config(['inquiries.debug' => true]);

    $logs = captureLogs(function () {
        $this->post('/zapitvane', pipelinePayload(['hp_note' => 'x']));
        $token = (string) Str::uuid();
        $this->post('/zapitvane', pipelinePayload(['submission_token' => $token]));
        $this->post('/zapitvane', pipelinePayload(['submission_token' => $token]));
        $this->post('/zapitvane', pipelinePayload(['phone' => 'abc']));
        config(['inquiries.notify_to' => null]);
        $this->post('/zapitvane', pipelinePayload());
    });
    $stages = collect($logs)->pluck(1)->filter(fn ($m) => str_starts_with((string) $m, 'inquiry_'))->unique()->all();

    expect($stages)->toContain('inquiry_spam_rejected')->toContain('inquiry_duplicate_rejected')
        ->toContain('inquiry_validation_failed')->toContain('inquiry_notification_failed');
    expect(json_encode($logs, JSON_UNESCAPED_UNICODE))->not->toContain('0881234567')->not->toContain('Секретно');
});

it('logs inquiry_exception when the database write fails', function () {
    config(['inquiries.debug' => true]);
    Inquiry::creating(function () {
        throw new RuntimeException('db down: password=hunter2');
    });

    $logs = captureLogs(fn () => $this->from('/contact')->post('/zapitvane', pipelinePayload())->assertSessionHasErrors('form'));

    expect(collect($logs)->pluck(1))->toContain('inquiry_exception');
    expect(json_encode($logs))->not->toContain('hunter2')->and(collect($logs)->pluck(1))->not->toContain('inquiry_database_saved');
});

// ---- CLI vs PHP-FPM comparison -----------------------------------------------------------------

it('produces a stable fingerprint that changes when the web and CLI settings would differ', function () {
    $a = RuntimeInfo::fingerprint();
    expect(RuntimeInfo::fingerprint())->toBe($a);

    config(['inquiries.notify_to' => 'other@example.test']);
    expect(RuntimeInfo::fingerprint())->not->toBe($a);

    config(['inquiries.notify_to' => 'owner@example.test', 'mail.default' => 'log']);
    expect(RuntimeInfo::fingerprint())->not->toBe($a);
});

it('prints the diagnostic snapshot without secrets or personal data', function () {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.password' => 'SMTP-SECRET-PASS', 'mail.mailers.smtp.username' => 'smtp-user-name', 'inquiries.notify_to' => 'owner@example.test']);
    $this->post('/zapitvane', pipelinePayload(['phone' => '0887654321']));

    $this->artisan('inquiries:diagnose')
        ->expectsOutputToContain('FINGERPRINT')
        ->expectsOutputToContain('inquiries rows')
        ->doesntExpectOutputToContain('SMTP-SECRET-PASS')
        ->doesntExpectOutputToContain('smtp-user-name')
        ->doesntExpectOutputToContain('owner@example.test')
        ->doesntExpectOutputToContain('0887654321')
        ->assertSuccessful();
});

it('keeps the form display and its processing behind the same flag', function () {
    config(['inquiries.enabled' => false]);
    $this->get('/contact')->assertDontSee('name="hp_note"', false);
    $this->post('/zapitvane', pipelinePayload())->assertNotFound();

    config(['inquiries.enabled' => true]);
    $this->get('/contact')->assertSee('name="hp_note"', false);
    $this->post('/zapitvane', pipelinePayload())->assertRedirect(route('inquiry.thanks'));
});
