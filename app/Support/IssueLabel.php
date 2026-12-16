<?php

namespace App\Support;

use App\Models\Issue;
use App\Models\Volume;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Libellés d'un numéro (lot D) : numéro de volume / de numéro déduits des titres
 * (ex. « Volume 2 », « N1 »), à défaut de leur rang. Un numéro saisi (`display_number`, #72) prévaut.
 */
class IssueLabel
{
    /** Premier entier court d'un titre court (« Volume 2 », « N°3 »), sinon null (ex. « Décembre 2025 »). */
    public static function parseNumber(?string $title): ?int
    {
        if ($title !== null && preg_match('/^\D{0,14}?(\d{1,3})\D{0,3}$/u', trim($title), $m)) {
            return (int) $m[1];
        }

        return null;
    }

    public static function volumeNumber(Volume $volume): int
    {
        return self::parseNumber($volume->title)
            ?? 1 + Volume::where(fn ($q) => $q->where('year', '<', $volume->year)
                ->orWhere(fn ($w) => $w->where('year', $volume->year)->where('id', '<', $volume->id)))->count();
    }

    public static function issueNumber(Issue $issue): int
    {
        return $issue->display_number
            ?: self::parseNumber($issue->title)
            ?? 1 + Issue::where('volume_id', $issue->volume_id)
                ->where(fn ($q) => $q->where('publication_date', '<', $issue->publication_date)
                    ->orWhere(fn ($w) => $w->where('publication_date', $issue->publication_date)->where('id', '<', $issue->id)))->count();
    }

    /** « V2 · N° 1 » */
    public static function short(Issue $issue): string
    {
        $issue->loadMissing('volume');

        return $issue->volume
            ? 'V'.self::volumeNumber($issue->volume).' · N° '.self::issueNumber($issue)
            : 'N° '.self::issueNumber($issue);
    }

    /** « Vol. 2, N° 1 » */
    public static function long(Issue $issue): string
    {
        $issue->loadMissing('volume');

        return $issue->volume
            ? 'Vol. '.self::volumeNumber($issue->volume).', N° '.self::issueNumber($issue)
            : 'N° '.self::issueNumber($issue);
    }

    public static function year(Issue $issue): ?string
    {
        return $issue->publication_date ? substr((string) $issue->publication_date, 0, 4) : null;
    }

    /** « Décembre 2025 » : libellé saisi, sinon mois et année de parution. */
    public static function parution(Issue $issue): string
    {
        if (filled($issue->published_label)) {
            return $issue->published_label;
        }
        if (! $issue->publication_date) {
            return '';
        }

        return Str::ucfirst(Carbon::parse($issue->publication_date)->locale(app()->getLocale())->translatedFormat('F Y'));
    }
}
