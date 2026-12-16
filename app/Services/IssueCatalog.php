<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Issue;
use Illuminate\Http\Request;

/** Requêtes de la page « Publications » (lot D). Seuls les numéros publiés sont visibles. */
class IssueCatalog
{
    public const PER_PAGE = 12;

    public const SORTS = ['recent' => 'Plus récentes', 'old' => 'Plus anciennes', 'type' => 'Par type'];

    /** Paramètres GET normalisés (valeurs inconnues ignorées). */
    public function filters(Request $request): array
    {
        $types = array_values(array_intersect(array_keys(Issue::TYPES), (array) $request->query('type', [])));
        $lang = (string) $request->query('lang', '');
        $year = (string) $request->query('year', '');
        $sort = (string) $request->query('sort', 'recent');

        return [
            'q' => trim(mb_substr((string) $request->query('q', ''), 0, 100)),
            'type' => $types,
            'lang' => array_key_exists($lang, config('tinga.article_languages', [])) ? $lang : '',
            'year' => preg_match('/^\d{4}$/', $year) ? $year : '',
            'sort' => array_key_exists($sort, self::SORTS) ? $sort : 'recent',
        ];
    }

    public function isFiltered(array $f): bool
    {
        return $f['q'] !== '' || $f['type'] || $f['lang'] !== '' || $f['year'] !== '' || $f['sort'] !== 'recent';
    }

    private function base(array $f, bool $withType)
    {
        $q = Issue::query()->isPublished();
        if ($f['q'] !== '') {
            $q->insensitiveLike('title', $f['q']);
        }
        if ($withType && $f['type']) {
            $q->whereIn('type', $f['type']);
        }
        if ($f['year'] !== '') {
            $q->whereYear('publication_date', $f['year']);
        }
        if ($f['lang'] !== '') {
            $lang = $f['lang'];
            $q->whereHas('articles', fn ($a) => $a->published()->where(function ($w) use ($lang) {
                $w->where('language', $lang);
                if ($lang === 'fr') {
                    $w->orWhereNull('language')->orWhere('language', '');
                }
            }));
        }

        return $q;
    }

    public function paginate(array $f)
    {
        $q = $this->base($f, true)->with('volume')
            ->withCount(['articles as published_articles_count' => fn ($a) => $a->published()]);
        switch ($f['sort']) {
            case 'old':
                $q->orderBy('publication_date')->orderBy('id');
                break;
            case 'type':
                $cases = '';
                $bindings = [];
                foreach (array_keys(Issue::TYPES) as $i => $t) {
                    $cases .= ' WHEN type = ? THEN '.$i;
                    $bindings[] = $t;
                }
                $q->orderByRaw('CASE'.$cases.' ELSE 99 END', $bindings)->orderByDesc('publication_date')->orderByDesc('id');
                break;
            default:
                $q->orderByDesc('publication_date')->orderByDesc('id');
        }
        $page = $q->paginate(self::PER_PAGE)->withQueryString();

        $langs = Article::published()->whereIn('issue_id', $page->pluck('id'))->get(['issue_id', 'language'])
            ->groupBy('issue_id')
            ->map(fn ($rows) => $rows->map(fn ($a) => $a->language ?: 'fr')->unique()->values()->all());
        foreach ($page as $issue) {
            $issue->setAttribute('language_codes', $langs[$issue->id] ?? []);
        }

        return $page;
    }

    /** Compteur par type (filtres hors type appliqués). */
    public function typeCounts(array $f): array
    {
        $rows = $this->base($f, false)->selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type');
        $out = [];
        foreach (Issue::TYPES as $code => $label) {
            $out[$code] = (int) ($rows[$code] ?? 0);
        }

        return $out;
    }

    /** Langues présentes dans les articles publiés des numéros publiés (code => libellé). */
    public function languageOptions(): array
    {
        $codes = Article::published()->whereHas('issue', fn ($i) => $i->isPublished())
            ->distinct()->pluck('language')->map(fn ($l) => $l ?: 'fr')->unique();
        $labels = config('tinga.article_languages', []);
        $out = [];
        foreach ($labels as $code => $label) {
            if ($codes->contains($code)) {
                $out[$code] = $label;
            }
        }

        return $out;
    }

    public function yearOptions(): array
    {
        return Issue::query()->isPublished()->pluck('publication_date')
            ->map(fn ($d) => substr((string) $d, 0, 4))->filter()->unique()->sortDesc()->values()->all();
    }

    public function latestPublished(): ?Issue
    {
        return Issue::query()->isPublished()->with('volume')
            ->withCount(['articles as published_articles_count' => fn ($a) => $a->published()])
            ->orderByDesc('publication_date')->orderByDesc('id')->first();
    }
}
