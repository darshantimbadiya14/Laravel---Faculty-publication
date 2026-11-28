<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    use LogsActivity;

    protected $fillable = [
        'employee_code', 'name', 'email', 'phone', 'department',
        'designation', 'joining_date', 'profile_image',
    ];

    protected $casts = [
        'joining_date' => 'date',
    ];

    public function certifications(): HasMany
    {
        return $this->hasMany(Certification::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function getProfileImageUrlAttribute(): ?string
    {
        return $this->profile_image ? asset('storage/' . $this->profile_image) : null;
    }

    public function getInitialAttribute(): string
    {
        return strtoupper(mb_substr($this->name, 0, 1));
    }

    public static function nextCode(): string
    {
        $n = (int) static::max('id') + 1;
        $code = 'EMP-' . str_pad((string) $n, 3, '0', STR_PAD_LEFT);

        while (static::where('employee_code', $code)->exists()) {
            $n++;
            $code = 'EMP-' . str_pad((string) $n, 3, '0', STR_PAD_LEFT);
        }

        return $code;
    }

    public function activityLabel(): string
    {
        return $this->employee_code . ' - ' . $this->name;
    }
}
