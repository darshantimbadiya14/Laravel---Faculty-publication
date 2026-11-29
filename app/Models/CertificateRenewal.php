<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row = one renewal (request). The full list for a certification is its Renewal History.
 */
class CertificateRenewal extends Model
{
    use LogsActivity;

    protected $fillable = [
        'certification_id', 'requested_by', 'old_expiry_date', 'new_expiry_date',
        'remarks', 'status', 'processed_by', 'processed_at',
    ];

    protected $casts = [
        'old_expiry_date' => 'date',
        'new_expiry_date' => 'date',
        'processed_at'    => 'datetime',
    ];

    public function certification(): BelongsTo
    {
        return $this->belongsTo(Certification::class)->withTrashed();
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'success',
            'rejected' => 'secondary',
            default    => 'warning',
        };
    }

    public function activityLabel(): string
    {
        return 'Renewal of ' . ($this->certification?->certificate_number ?? '#' . $this->certification_id);
    }
}
