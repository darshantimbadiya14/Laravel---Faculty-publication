<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Faculty extends Model
{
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
}
