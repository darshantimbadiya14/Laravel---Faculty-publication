<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Publication extends Model
{
    public const TYPES = [
        'Journal Article',
        'Conference Paper',
        'Book Chapter',
        'Book',
        'Patent',
    ];

    public const INDEXING = [
        'Scopus',
        'Web of Science',
        'UGC-CARE',
        'Other',
        'None',
    ];

    public const STATUSES = [
        'Published',
        'Accepted',
        'Under Review',
    ];

    protected $fillable = [
        'faculty_id',
        'title',
        'publication_type',
        'venue',
        'co_authors',
        'publication_date',
        'issn_isbn',
        'doi',
        'indexing',
        'status',
        'url',
        'abstract',
    ];

    protected $casts = [
        'publication_date' => 'date',
    ];

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * Apply the search and filter options used on the listing page.
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('title', 'like', "%{$search}%")
                      ->orWhere('venue', 'like', "%{$search}%")
                      ->orWhere('co_authors', 'like', "%{$search}%");
                });
            })
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('publication_type', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['faculty_id'] ?? null, fn ($q, $v) => $q->where('faculty_id', $v))
            ->when($filters['year'] ?? null, fn ($q, $v) => $q->whereYear('publication_date', $v));
    }
}
