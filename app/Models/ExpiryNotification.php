<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpiryNotification extends Model
{
    protected $fillable = ['certification_id', 'days_before', 'expiry_date', 'sent_to', 'sent_at'];

    protected $casts = [
        'expiry_date' => 'date',
        'sent_at'     => 'datetime',
    ];

    public function certification(): BelongsTo
    {
        return $this->belongsTo(Certification::class);
    }
}
