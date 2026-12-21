<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inquiry extends Model
{
    public const NOTIFICATION_PENDING = 'pending';

    public const NOTIFICATION_SENT = 'sent';

    public const NOTIFICATION_FAILED = 'failed';

    protected $fillable = [
        'name', 'phone', 'service', 'location', 'urgency', 'message',
        'status', 'source_page', 'notification_status', 'submission_token',
    ];

    public function photos(): HasMany
    {
        return $this->hasMany(InquiryPhoto::class);
    }

    public function urgencyLabel(): string
    {
        return match ($this->urgency) {
            'yes' => 'Да – има активен теч',
            'no' => 'Не',
            default => 'Не е посочено / не знае',
        };
    }
}
