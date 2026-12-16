<?php

namespace App\Support;

use App\Models\Article;
use Illuminate\Support\Str;

/** Citation APA 7, BibTeX et RIS d'un article (lot D). Charger issue.volume, articleUsers.user. */
class ArticleCitation
{
    /** @return \Illuminate\Support\Collection<int, array{first:string,last:string,full:string,orcid:?string,affiliation:?string}> */
    public static function authors(Article $article)
    {
        $article->loadMissing('articleUsers.user');

        return $article->articleUsers
            ->sortBy(fn ($au) => [$au->order ?: PHP_INT_MAX, $au->id])
            ->filter(fn ($au) => $au->user)
            ->map(function ($au) {
                $u = $au->user;
                $orcid = null;
                if (preg_match('/\d{4}-\d{4}-\d{4}-\d{3}[\dX]/', (string) $u->orcid, $m)) {
                    $orcid = $m[0];
                }

                return [
                    'first' => trim((string) $u->firstname),
                    'last' => trim((string) $u->lastname),
                    'full' => trim($u->firstname.' '.$u->lastname),
                    'orcid' => $orcid,
                    'affiliation' => filled($au->affiliation) ? $au->affiliation : (filled($u->institution) ? $u->institution : null),
                ];
            })->values();
    }

    private static function lastName(string $s): string
    {
        return ($s !== '' && mb_strtoupper($s) === $s) ? mb_convert_case(mb_strtolower($s), MB_CASE_TITLE) : $s;
    }

    private static function initials(string $first): string
    {
        $out = [];
        foreach (preg_split('/\s+/u', trim($first), -1, PREG_SPLIT_NO_EMPTY) as $tok) {
            $out[] = implode('-', array_map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)).'.', array_filter(explode('-', $tok))));
        }

        return implode(' ', $out);
    }

    public static function year(Article $article): ?string
    {
        $issue = $article->issue;
        if ($issue && IssueLabel::year($issue)) {
            return IssueLabel::year($issue);
        }

        return $article->publication_date ? $article->publication_date->format('Y') : null;
    }

    private static function pages(Article $article): ?string
    {
        return filled($article->pages) ? preg_replace('/\s*[-–—]+\s*/u', '–', trim($article->pages)) : null;
    }

    private static function plain(?string $v): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $v), ENT_QUOTES | ENT_HTML5)));
    }

    public static function url(Article $article): string
    {
        return filled($article->doi) ? 'https://doi.org/'.$article->doi : route('web.articles.show', $article->id);
    }

    /** @return array{text:string,html:string} */
    public static function apa(Article $article): array
    {
        $article->loadMissing('issue.volume');
        $names = self::authors($article)->map(fn ($a) => self::lastName($a['last']).($a['first'] ? ', '.self::initials($a['first']) : ''))->all();
        $n = count($names);
        if ($n === 0) {
            $auth = '';
        } elseif ($n === 1) {
            $auth = $names[0];
        } elseif ($n === 2) {
            $auth = $names[0].' & '.$names[1];
        } elseif ($n <= 20) {
            $auth = implode(', ', array_slice($names, 0, -1)).', & '.$names[$n - 1];
        } else {
            $auth = implode(', ', array_slice($names, 0, 19)).', . . . '.$names[$n - 1];
        }
        $title = self::plain($article->title);
        $titleDot = preg_match('/[.?!]$/u', $title) ? $title : $title.'.';
        $year = self::year($article) ?: 's. d.';
        $journal = (string) tinga_setting('journal.name', 'Tɩ́ɩ́ŋá');
        $issue = $article->issue;
        $vol = $issue?->volume ? (string) IssueLabel::volumeNumber($issue->volume) : null;
        $num = $issue ? (string) IssueLabel::issueNumber($issue) : null;
        $pages = self::pages($article);
        $url = self::url($article);

        $head = $auth !== '' ? $auth.' ('.$year.'). '.$titleDot : $titleDot.' ('.$year.').';
        $jText = $journal.($vol ? ', '.$vol : '');
        $tail = ($num && $vol ? '('.$num.')' : '').($pages ? ', '.$pages : '').'.';
        $text = $head.' '.$jText.$tail.' '.$url;
        $html = e($head).' <em>'.e($jText).'</em>'.e($tail).' '.e($url);

        return ['text' => $text, 'html' => $html];
    }

    private static function bib(?string $v): string
    {
        $v = self::plain($v);
        $map = ['\\' => '\\textbackslash{}', '{' => '\\{', '}' => '\\}', '&' => '\\&', '%' => '\\%', '$' => '\\$', '#' => '\\#', '_' => '\\_', '~' => '\\textasciitilde{}', '^' => '\\textasciicircum{}'];

        return strtr($v, $map);
    }

    public static function bibtex(Article $article): string
    {
        $article->loadMissing('issue.volume');
        $authors = self::authors($article);
        $issue = $article->issue;
        $year = self::year($article);
        $key = 'tinga_'.Str::of(Str::ascii($authors->first()['last'] ?? 'anon'))->lower()->replaceMatches('/[^a-z0-9]/', '').'_'.$year.'_'.$article->id;
        $lang = ['fr' => 'french', 'en' => 'english', 'de' => 'german'][$article->language ?: 'fr'] ?? null;
        $f = [
            'author' => $authors->isNotEmpty() ? $authors->map(fn ($a) => self::bib(self::lastName($a['last']).($a['first'] ? ', '.$a['first'] : '')))->implode(' and ') : null,
            'title' => '{'.self::bib($article->title).'}',
            'journal' => self::bib((string) tinga_setting('journal.name', 'Tɩ́ɩ́ŋá')),
            'year' => $year,
            'volume' => $issue?->volume ? (string) IssueLabel::volumeNumber($issue->volume) : null,
            'number' => $issue ? (string) IssueLabel::issueNumber($issue) : null,
            'pages' => self::pages($article) ? str_replace('–', '--', self::pages($article)) : null,
            'issn' => tinga_setting('journal.issn'),
            'doi' => filled($article->doi) ? self::bib($article->doi) : null,
            'url' => self::bib(self::url($article)),
            'language' => $lang,
            'keywords' => filled($article->keywords) ? self::bib($article->keywords) : null,
            'abstract' => filled($article->abstract) ? self::bib($article->abstract) : null,
        ];
        $lines = [];
        foreach ($f as $k => $v) {
            if (filled($v)) {
                $lines[] = '  '.$k.' = {'.$v.'}';
            }
        }

        return '@article{'.$key.",\n".implode(",\n", $lines)."\n}\n";
    }

    public static function ris(Article $article): string
    {
        $article->loadMissing('issue.volume');
        $issue = $article->issue;
        $rows = [['TY', 'JOUR']];
        foreach (self::authors($article) as $a) {
            $rows[] = ['AU', self::lastName($a['last']).($a['first'] ? ', '.$a['first'] : '')];
        }
        $rows[] = ['TI', $article->title];
        if (filled($article->title_en)) {
            $rows[] = ['TT', $article->title_en];
        }
        $rows[] = ['T2', tinga_setting('journal.name', 'Tɩ́ɩ́ŋá')];
        $rows[] = ['PY', self::year($article)];
        if ($article->publication_date) {
            $rows[] = ['DA', $article->publication_date->format('Y/m/d')];
        }
        if ($issue?->volume) {
            $rows[] = ['VL', IssueLabel::volumeNumber($issue->volume)];
        }
        if ($issue) {
            $rows[] = ['IS', IssueLabel::issueNumber($issue)];
        }
        if ($p = self::pages($article)) {
            [$sp, $ep] = array_pad(explode('–', $p, 2), 2, null);
            $rows[] = ['SP', $sp];
            $rows[] = ['EP', $ep];
        }
        $rows[] = ['DO', $article->doi];
        $rows[] = ['UR', self::url($article)];
        $rows[] = ['SN', tinga_setting('journal.issn')];
        $rows[] = ['LA', $article->language ?: 'fr'];
        foreach (preg_split('/\s*[,;]\s*/u', (string) $article->keywords, -1, PREG_SPLIT_NO_EMPTY) as $k) {
            $rows[] = ['KW', $k];
        }
        $rows[] = ['AB', $article->abstract];
        $out = '';
        foreach ($rows as [$tag, $val]) {
            $val = self::plain((string) $val);
            if ($val !== '') {
                $out .= $tag.'  - '.$val."\r\n";
            }
        }

        return $out."ER  - \r\n";
    }
}
