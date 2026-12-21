<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInquiryRequest;
use App\Models\Inquiry;
use App\Models\InquiryPhoto;
use App\Services\InquiryNotifier;
use App\Support\InquiryDebug;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class InquiryController extends Controller
{
    public function store(StoreInquiryRequest $request, InquiryNotifier $notifier): RedirectResponse
    {
        // Honeypot: bots fill the hidden field. Pretend success, store nothing (and never count it as a lead).
        if ($request->filled(StoreInquiryRequest::HONEYPOT)) {
            InquiryDebug::spam('honeypot');

            return $this->done();
        }

        $data = $request->validated();
        $token = $data['submission_token'];

        // Idempotency: a repeated submission with the same token is a success, not a new inquiry.
        if (Inquiry::where('submission_token', $token)->exists()) {
            InquiryDebug::log('inquiry_duplicate_rejected', ['reason' => 'token_exists']);

            return $this->done();
        }

        $disk = Storage::disk(config('inquiries.disk'));
        $stored = [];

        try {
            $inquiry = DB::transaction(function () use ($request, $data, $token, $disk, &$stored) {
                $inquiry = Inquiry::create([
                    'name' => $this->clean($data['name'] ?? null),
                    'phone' => $this->clean($data['phone']),
                    'service' => $this->serviceLabel($data['service']),
                    'location' => $this->clean($data['location'] ?? null),
                    'urgency' => $data['urgency'] ?? 'unknown',
                    'message' => $this->clean($data['message'] ?? null),
                    'status' => 'new',
                    'source_page' => $request->sourcePage(),
                    'notification_status' => Inquiry::NOTIFICATION_PENDING,
                    'submission_token' => $token,
                ]);

                foreach ($request->file('photos', []) as $file) {
                    $extension = $file->guessExtension() ?: 'jpg';
                    $name = config('inquiries.directory').'/'.now()->format('Y/m').'/'.Str::random(40).'.'.$extension;
                    $mime = (string) $file->getMimeType();
                    $size = (int) $file->getSize();

                    $disk->putFileAs(dirname($name), $file, basename($name));
                    $stored[] = $name;

                    $inquiry->photos()->create(['path' => $name, 'mime' => $mime, 'size' => $size]);
                }

                return $inquiry;
            });
        } catch (UniqueConstraintViolationException) {
            // Lost a race against an identical concurrent submission.
            $this->discard($disk, $stored);
            InquiryDebug::log('inquiry_duplicate_rejected', ['reason' => 'unique_race']);

            return $this->done();
        } catch (Throwable $e) {
            $this->discard($disk, $stored);
            Log::error('Inquiry could not be saved', ['exception' => $e::class]);
            InquiryDebug::exception($e, 'database_save');

            return back()->withInput($request->except('photos'))
                ->withErrors(['form' => 'Запитването не можа да бъде изпратено. Моля, опитайте отново или се обадете на '.config('site.phone').'.']);
        }

        InquiryDebug::log('inquiry_database_saved', ['inquiry_id' => $inquiry->id, 'photos' => $inquiry->photos()->count()]);

        // Persisted first; delivery problems never lose the inquiry.
        $notifier->send($inquiry);

        // Only a newly stored inquiry is a lead (not honeypot hits, duplicates or races).
        return $this->done($token);
    }

    public function thanks(): Response
    {
        // Only reachable straight after a submission (one-shot flash). A direct
        // visit or a refresh is redirected, so it can never count as a new inquiry.
        if (! session('inquiry_submitted')) {
            return redirect()->route('contact');
        }

        return response()
            ->view('inquiries.thanks')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    /** Expiring, signed download of a private photo (link comes from the notification e-mail). */
    public function photo(Request $request, InquiryPhoto $photo): Response
    {
        $disk = Storage::disk(config('inquiries.disk'));
        abort_unless($disk->exists($photo->path), 404);

        return $disk->response($photo->path, null, [
            'Content-Type' => $photo->mime,
            'Content-Disposition' => 'inline; filename="photo-'.$photo->id.'.'.pathinfo($photo->path, PATHINFO_EXTENSION).'"',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function done(?string $leadToken = null): RedirectResponse
    {
        return redirect()->route('inquiry.thanks')
            ->with('inquiry_submitted', true)
            ->with('inquiry_lead', $leadToken);
    }

    private function clean(?string $value): ?string
    {
        $value = trim(strip_tags((string) $value));

        return $value === '' ? null : $value;
    }

    private function serviceLabel(string $key): string
    {
        return config("site.services.$key.title") ?? 'Не съм сигурен каква услуга ми трябва';
    }

    private function discard($disk, array $paths): void
    {
        foreach ($paths as $path) {
            $disk->delete($path);
        }
    }
}
