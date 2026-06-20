<?php

namespace App\Models;

use App\Enums\SmsProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunicationSetting extends Model
{
    protected $fillable = [
        'school_id', 'default_sms_provider', 'sms_enabled', 'email_enabled',
        'whatsapp_enabled', 'whatsapp_provider', 'sender_name',
    ];

    protected function casts(): array
    {
        return [
            'default_sms_provider' => SmsProvider::class,
            'sms_enabled' => 'boolean',
            'email_enabled' => 'boolean',
            'whatsapp_enabled' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
