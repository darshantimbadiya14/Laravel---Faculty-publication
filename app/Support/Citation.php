<?php

namespace App\Support;

use App\Models\Publication;
use Illuminate\Support\Str;

/**
 * Ready-to-copy references for a publication.
 */
class Citation
{
    public static function apa(Publication $p): string
    {
        $volume = $p->volume ? ", {$p->volume}".($p->issue ? "({$p->issue})" : '') : '';
        $pages = $p->pages ? ", {$p->pages}" : '';

        return self::authors($p, ', ')." ({$p->publication_date->year}). {$p->title}. {$p->venue}{$volume}{$pages}."
            .($p->doi ? " https://doi.org/{$p->doi}" : '');
    }

    public static function ieee(Publication $p): string
    {
        $parts = array_filter([
            $p->venue,
            $p->volume ? "vol. {$p->volume}" : null,
            $p->issue ? "no. {$p->issue}" : null,
            $p->pages ? (preg_match('/[-\x{2013}]/u', $p->pages) ? 'pp. ' : 'p. ').$p->pages : null,
            $p->publication_date->format('M. Y'),
            $p->doi ? "doi: {$p->doi}" : null,
        ]);

        return self::authors($p, ', ').', "'.$p->title.'," '.implode(', ', $parts).'.';
    }

    public static function bibtex(Publication $p): string
    {
        [$type, $venueField] = match ($p->publication_type) {
            'Journal Article' => ['article', 'journal'],
            'Conference Paper' => ['inproceedings', 'booktitle'],
            'Book Chapter' => ['incollection', 'booktitle'],
            'Book' => ['book', 'publisher'],
            default => ['misc', 'howpublished'],
        };

        $fields = array_filter([
            'author' => self::authors($p, ' and '),
            'title' => $p->title,
            $venueField => $p->venue,
            'year' => (string) $p->publication_date->year,
            'volume' => $p->volume,
            'number' => $p->issue,
            'pages' => $p->pages ? preg_replace('/\s*[-\x{2013}]\s*/u', '--', $p->pages) : null,
            'doi' => $p->doi,
        ]);

        $key = Str::slug(Str::afterLast($p->faculty->name, ' '), '').$p->publication_date->year.'n'.$p->id;
        $lines = [];

        foreach ($fields as $name => $value) {
            $value = $name === 'doi' ? $value : preg_replace('/(?<!\\\\)([&%$#_{}])/', '\\\\$1', $value);
            $lines[] = "  {$name} = {{$value}}";
        }

        return "@{$type}{{$key},\n".implode(",\n", $lines)."\n}";
    }

    /** The faculty member first, then the co-authors. The faculty member is not repeated. */
    private static function authors(Publication $p, string $separator): string
    {
        $name = trim(preg_replace('/^(Dr|Prof|Mr|Mrs|Ms)\.?\s+/i', '', $p->faculty->name));

        return collect(explode(',', (string) $p->co_authors))
            ->map(fn ($author) => trim($author))
            ->filter()
            ->reject(fn ($author) => strcasecmp($author, $name) === 0)
            ->prepend($name)
            ->implode($separator);
    }
}
