<?php

namespace App\Services;

use App\Mail\InquiryReceived;
use App\Models\Inquiry;
use App\Support\InquiryDebug;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends the owner notification and records the outcome on the inquiry.
 * Never throws and never logs personal data - only the inquiry id and the
 * exception class. The inquiry is always already persisted when this runs.
 */
class InquiryNotifier
{
    public function send(Inquiry $inquiry): bool
    {
        $recipient = config('inquiries.notify_to');
        InquiryDebug::log('inquiry_notification_started', ['inquiry_id' => $inquiry->id]);

        if (! is_string($recipient) || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $this->mark($inquiry, Inquiry::NOTIFICATION_FAILED);
            Log::warning('Inquiry notification skipped: INQUIRY_NOTIFY_TO is not configured', ['inquiry_id' => $inquiry->id]);
            InquiryDebug::log('inquiry_notification_failed', ['inquiry_id' => $inquiry->id, 'reason' => 'no_recipient'], 'warning');

            return false;
        }

        try {
            Mail::to($recipient)->send(new InquiryReceived($inquiry->loadMissing('photos')));
        } catch (Throwable $e) {
            $this->mark($inquiry, Inquiry::NOTIFICATION_FAILED);
            Log::warning('Inquiry notification failed', ['inquiry_id' => $inquiry->id, 'exception' => $e::class]);
            InquiryDebug::log('inquiry_notification_failed', ['inquiry_id' => $inquiry->id, 'reason' => 'mail_exception', 'exception' => $e::class], 'warning');

            return false;
        }

        $this->mark($inquiry, Inquiry::NOTIFICATION_SENT);
        InquiryDebug::log('inquiry_notification_sent', ['inquiry_id' => $inquiry->id]);

        return true;
    }

    private function mark(Inquiry $inquiry, string $status): void
    {
        $inquiry->forceFill(['notification_status' => $status])->save();
    }
}
