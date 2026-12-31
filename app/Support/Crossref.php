<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Reads publication details from Crossref, the public DOI registry (no API key needed).
 */
class Crossref
{
    private const TYPES = [
        'journal-article' => 'Journal Article',
        'proceedings-article' => 'Conference Paper',
        'book-chapter' => 'Book Chapter',
        'book' => 'Book',
        'monograph' => 'Book',
        'edited-book' => 'Book',
    ];

    /**
     * @return array<string, mixed>|null values for the publication form, or null when the DOI is unknown
     */
    public static function find(string $doi): ?array
    {
        $response = Http::connectTimeout(4)
            ->timeout(10)
            ->acceptJson()
            ->get('https://api.crossref.org/works/'.rawurlencode($doi));

        if ($response->notFound()) {
            return null;
        }

        $work = $response->throw()->json('message') ?? [];

        $authors = collect($work['author'] ?? [])
            ->map(fn (array $a) => trim(($a['given'] ?? '').' '.($a['family'] ?? $a['name'] ?? '')))
            ->filter();

        return array_filter([
            'title' => Str::limit(self::text($work['title'][0] ?? ''), 255, ''),
            'publication_type' => self::TYPES[$work['type'] ?? ''] ?? null,
            'venue' => Str::limit(self::text($work['container-title'][0] ?? $work['publisher'] ?? ''), 255, ''),
            'co_authors' => Str::limit($authors->implode(', '), 500, ''),
            'publication_date' => self::date($work['issued']['date-parts'][0] ?? []),
            'volume' => $work['volume'] ?? null,
            'issue' => $work['issue'] ?? null,
            'pages' => $work['page'] ?? null,
            'issn_isbn' => $work['ISSN'][0] ?? $work['ISBN'][0] ?? null,
            'citations' => $work['is-referenced-by-count'] ?? null,
            'url' => 'https://doi.org/'.$doi,
            'abstract' => Str::limit(self::text($work['abstract'] ?? ''), 3000, ''),
        ], fn ($value) => $value !== null && $value !== '');
    }

    private static function text(string $value): string
    {
        return Str::squish(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5));
    }

    /** Crossref may know only the year or the month. The missing parts become 01. */
    private static function date(array $parts): ?string
    {
        return empty($parts[0]) ? null : sprintf('%04d-%02d-%02d', $parts[0], $parts[1] ?? 1, $parts[2] ?? 1);
    }
}
