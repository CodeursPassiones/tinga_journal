<?php

namespace App\Support;

use App\Models\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/** Aides d'affichage des événements (dates en français, Markdown, tailles, URL de fichiers). */
class EventPresenter
{
    /** Types d'événement proposés dans l'administration. */
    public const TYPES = [
        'Colloque international',
        'Colloque',
        'Séminaire doctoral',
        "Journée d'étude",
        'Table ronde',
        'Conférence',
    ];

    /** Markdown simple, HTML brut retiré, liens dangereux refusés. */
    public static function markdown(?string $text): HtmlString
    {
        return new HtmlString(Str::markdown((string) $text, ['html_input' => 'strip', 'allow_unsafe_links' => false]));
    }

    /** « 14–16 octobre 2026 », « 28 octobre – 2 novembre 2026 », « 5 novembre 2026 ». */
    public static function dateRange(Event $event): string
    {
        $start = $event->starts_at?->copy()->locale(app()->getLocale());
        if (! $start) {
            return '';
        }
        $end = $event->ends_at?->copy()->locale(app()->getLocale());
        if (! $end || $end->isSameDay($start)) {
            return $start->translatedFormat('j F Y');
        }
        if ($end->year === $start->year && $end->month === $start->month) {
            return $start->translatedFormat('j').'–'.$end->translatedFormat('j F Y');
        }
        if ($end->year === $start->year) {
            return $start->translatedFormat('j F').' – '.$end->translatedFormat('j F Y');
        }

        return $start->translatedFormat('j F Y').' – '.$end->translatedFormat('j F Y');
    }

    /** « 1,2 Mo », « 640 Ko ». */
    public static function size(?int $bytes): string
    {
        if (! $bytes) {
            return '';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, __(','), __(' ')).' '.__('Mo');
        }

        return max(1, (int) round($bytes / 1024)).' '.__('Ko');
    }

    public static function fileUrl(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    public static function initials(string $name): string
    {
        $words = preg_split('/[\s.]+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_values(array_filter($words, fn ($w) => ! in_array(mb_strtolower($w), ['pr', 'dr', 'prof', 'mme', 'm'], true)));

        return mb_strtoupper(mb_substr($words[0] ?? '?', 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
    }
}
