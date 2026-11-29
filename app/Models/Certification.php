<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Certification extends Model
{
    use SoftDeletes, LogsActivity;

    public const STATUSES = ['active', 'pending', 'expired', 'rejected'];

    protected $fillable = [
        'certificate_number', 'certificate_name', 'employee_id', 'category_id',
        'issuing_organization', 'issue_date', 'expiry_date', 'status',
        'file_path', 'description', 'verification_token',
    ];

    protected $casts = [
        'issue_date'  => 'date',
        'expiry_date' => 'date',
    ];

    protected static function booted(): void
    {
        // Automatic unique certificate number + unique QR/verification token
        static::creating(function (Certification $c) {
            if (empty($c->certificate_number)) {
                $c->certificate_number = static::generateNumber();
            }
            if (empty($c->verification_token)) {
                $c->verification_token = (string) Str::uuid();
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /* Relations                                                           */
    /* ------------------------------------------------------------------ */

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(CertificateRenewal::class)->latest();
    }

    public function expiryNotifications(): HasMany
    {
        return $this->hasMany(ExpiryNotification::class);
    }

    /* ------------------------------------------------------------------ */
    /* Helpers / accessors                                                 */
    /* ------------------------------------------------------------------ */

    /** CERT-1001, CERT-1002 ... never re-used (soft-deleted records are counted too). */
    public static function generateNumber(): string
    {
        $n = 1000 + (int) static::withTrashed()->max('id') + 1;

        while (static::withTrashed()->where('certificate_number', 'CERT-' . $n)->exists()) {
            $n++;
        }

        return 'CERT-' . $n;
    }

    /** Real status shown to the user: active | pending | expired | rejected */
    public function getDisplayStatusAttribute(): string
    {
        if (in_array($this->status, ['pending', 'rejected'], true)) {
            return $this->status;
        }

        if ($this->status === 'expired') {
            return 'expired';
        }

        if ($this->expiry_date && $this->expiry_date->lt(today())) {
            return 'expired';
        }

        return 'active';
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->display_status) {
            'active'   => 'success',
            'pending'  => 'warning',
            'expired'  => 'danger',
            'rejected' => 'secondary',
            default    => 'light',
        };
    }

    /** Days until expiry (negative = already expired, null = no expiry). */
    public function getDaysLeftAttribute(): ?int
    {
        if (! $this->expiry_date) {
            return null;
        }

        return (int) today()->diffInDays($this->expiry_date, false);
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        $days = $this->days_left;

        return $this->display_status === 'active' && $days !== null && $days >= 0 && $days <= 30;
    }

    public function getFileExtensionAttribute(): ?string
    {
        return $this->file_path ? strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION)) : null;
    }

    public function getFileIsImageAttribute(): bool
    {
        return in_array($this->file_extension, ['jpg', 'jpeg', 'png'], true);
    }

    public function getVerifyUrlAttribute(): string
    {
        return route('verify.show', $this->verification_token);
    }

    public function activityLabel(): string
    {
        return $this->certificate_number . ' - ' . $this->certificate_name;
    }

    /* ------------------------------------------------------------------ */
    /* Scopes                                                              */
    /* ------------------------------------------------------------------ */

    /** Employees only see their own certificates. */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user && $user->isEmployee()) {
            return $query->where('employee_id', $user->employee_id ?? 0);
        }

        return $query;
    }

    public function scopeActiveNow(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today());
            });
    }

    public function scopeExpiredNow(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->where('status', 'expired')
              ->orWhere(function ($q2) {
                  $q2->where('status', 'active')
                     ->whereNotNull('expiry_date')
                     ->whereDate('expiry_date', '<', today());
              });
        });
    }

    public function scopeExpiringSoon(Builder $query, int $days = 30): Builder
    {
        return $query->where('status', 'active')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', today())
            ->whereDate('expiry_date', '<=', today()->addDays($days));
    }

    public function scopeFilter(Builder $query, array $f): Builder
    {
        return $query
            ->when($f['q'] ?? null, function ($q, $term) {
                $q->where(function ($w) use ($term) {
                    $w->where('certificate_number', 'like', "%{$term}%")
                      ->orWhere('certificate_name', 'like', "%{$term}%")
                      ->orWhere('issuing_organization', 'like', "%{$term}%")
                      ->orWhereHas('employee', function ($e) use ($term) {
                          $e->where('name', 'like', "%{$term}%")
                            ->orWhere('employee_code', 'like', "%{$term}%");
                      });
                });
            })
            ->when($f['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($f['employee_id'] ?? null, fn ($q, $v) => $q->where('employee_id', $v))
            ->when($f['status'] ?? null, function ($q, $s) {
                return match ($s) {
                    'active'   => $q->activeNow(),
                    'expired'  => $q->expiredNow(),
                    'expiring' => $q->expiringSoon(),
                    'pending'  => $q->where('status', 'pending'),
                    'rejected' => $q->where('status', 'rejected'),
                    default    => $q,
                };
            })
            ->when($f['expiry_from'] ?? null, fn ($q, $d) => $q->whereDate('expiry_date', '>=', $d))
            ->when($f['expiry_to'] ?? null, fn ($q, $d) => $q->whereDate('expiry_date', '<=', $d));
    }
}
