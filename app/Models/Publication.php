<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Publication extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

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

    public const QUARTILES = ['Q1', 'Q2', 'Q3', 'Q4'];

    public const APPROVAL_STATUSES = ['pending', 'approved', 'rejected'];

    /** Sort options offered on the listing page: key => [label, column, direction]. */
    public const SORTS = [
        'newest' => ['Newest first', 'publication_date', 'desc'],
        'oldest' => ['Oldest first', 'publication_date', 'asc'],
        'title' => ['Title A-Z', 'title', 'asc'],
        'citations' => ['Most cited', 'citations', 'desc'],
        'impact' => ['Highest impact factor', 'impact_factor', 'desc'],
    ];

    protected $fillable = [
        'faculty_id',
        'title',
        'publication_type',
        'venue',
        'co_authors',
        'publication_date',
        'volume',
        'issue',
        'pages',
        'issn_isbn',
        'doi',
        'indexing',
        'quartile',
        'impact_factor',
        'citations',
        'status',
        'url',
        'abstract',
    ];

    protected $casts = [
        'publication_date' => 'date',
        'reviewed_at' => 'datetime',
        'citations' => 'integer',
    ];

    protected static function booted(): void
    {
        static::forceDeleted(function (Publication $publication) {
            if ($publication->document_path) {
                Storage::delete($publication->document_path);
            }
        });
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function activityLabel(): string
    {
        return Str::limit($this->title, 200);
    }

    public function isApproved(): bool
    {
        return $this->approval_status === 'approved';
    }

    /**
     * Admin and staff see every record. Everyone else sees approved records and their own.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->canManagePublications()) {
            return $query;
        }

        return $query->where(function ($w) use ($user) {
            $w->where('approval_status', 'approved')
                ->when($user->faculty_id, fn ($q, $id) => $q->orWhere('faculty_id', $id));
        });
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
                        ->orWhere('co_authors', 'like', "%{$search}%")
                        ->orWhere('doi', 'like', "%{$search}%")
                        ->orWhereHas('faculty', fn ($f) => $f->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('publication_type', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['indexing'] ?? null, fn ($q, $v) => $q->where('indexing', $v))
            ->when($filters['approval'] ?? null, fn ($q, $v) => $q->where('approval_status', $v))
            ->when($filters['faculty_id'] ?? null, fn ($q, $v) => $q->where('faculty_id', $v))
            ->when($filters['department'] ?? null, fn ($q, $v) => $q->whereHas('faculty', fn ($f) => $f->where('department', $v)))
            ->when($filters['year'] ?? null, fn ($q, $v) => $q->whereYear('publication_date', $v));
    }

    public function scopeSorted(Builder $query, ?string $sort): Builder
    {
        [, $column, $direction] = self::SORTS[$sort] ?? self::SORTS['newest'];

        return $query->orderBy($column, $direction)->orderByDesc('id');
    }

    /**
     * SQL that extracts the year, for the database in use (YEAR() exists only on MySQL / MariaDB).
     */
    public static function yearSql(): string
    {
        return match ((new static)->getConnection()->getDriverName()) {
            'sqlite' => "strftime('%Y', publication_date)",
            'pgsql' => 'extract(year from publication_date)',
            default => 'YEAR(publication_date)',
        };
    }
}
