<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Faculty extends Model
{
    use HasFactory, LogsActivity;

    public const DEPARTMENTS = [
        'Computer Applications',
        'Computer Engineering',
        'Information Technology',
        'Electronics & Communication',
        'Mechanical Engineering',
        'Civil Engineering',
        'Management',
        'Science & Humanities',
    ];

    public const DESIGNATIONS = [
        'Professor',
        'Associate Professor',
        'Assistant Professor',
        'Visiting Faculty',
    ];

    protected $fillable = [
        'employee_code',
        'name',
        'email',
        'department',
        'designation',
        'phone',
    ];

    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function activityLabel(): string
    {
        return "{$this->name} ({$this->employee_code})";
    }

    /**
     * h-index: the largest h such that h approved publications have at least h citations each.
     */
    public function hIndex(): int
    {
        return $this->publications()
            ->where('approval_status', 'approved')
            ->orderByDesc('citations')
            ->pluck('citations')
            ->filter(fn (int $citations, int $position) => $citations >= $position + 1)
            ->count();
    }
}
