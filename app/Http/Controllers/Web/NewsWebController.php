<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\News;
use DOMDocument;
use Illuminate\Http\Response;

/** Refonte A (#47) : actualités publiques et flux RSS. */
class NewsWebController extends Controller
{
    public function index()
    {
        $category = request('categorie');
        if (! isset(News::CATEGORIES[$category])) {
            $category = null;
        }

        $news = News::published()
            ->inCategory($category)
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('v2.pages.web.news.index', compact('news', 'category'));
    }

    public function show(string $slug)
    {
        $item = News::published()->where('slug', $slug)->with(['author', 'issue', 'call'])->firstOrFail();

        return view('v2.pages.web.news.show', ['item' => $item]);
    }

    public function rss(): Response
    {
        $items = News::published()->orderByDesc('published_at')->orderByDesc('id')->limit(30)->get();

        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;
        $rss = $doc->createElement('rss');
        $rss->setAttribute('version', '2.0');
        $rss->setAttribute('xmlns:atom', 'http://www.w3.org/2005/Atom');
        $doc->appendChild($rss);

        $channel = $doc->createElement('channel');
        $rss->appendChild($channel);
        $text = function (string $name, ?string $value, $parent) use ($doc) {
            $el = $doc->createElement($name);
            $el->appendChild($doc->createTextNode($this->clean((string) $value)));
            $parent->appendChild($el);

            return $el;
        };

        $text('title', 'Tɩ́ɩ́ŋá : actualités', $channel);
        $text('link', route('v2.news.index'), $channel);
        $text('description', 'Les actualités de la revue Tɩ́ɩ́ŋá.', $channel);
        $text('language', 'fr', $channel);
        $self = $doc->createElement('atom:link');
        $self->setAttribute('href', route('v2.news.rss'));
        $self->setAttribute('rel', 'self');
        $self->setAttribute('type', 'application/rss+xml');
        $channel->appendChild($self);
        if ($items->isNotEmpty() && $items->first()->published_at) {
            $text('lastBuildDate', $items->first()->published_at->toRfc2822String(), $channel);
        }

        foreach ($items as $n) {
            $link = route('v2.news.show', $n->slug);
            $item = $doc->createElement('item');
            $text('title', $n->title, $item);
            $text('link', $link, $item);
            $guid = $text('guid', $link, $item);
            $guid->setAttribute('isPermaLink', 'true');
            if ($n->published_at) {
                $text('pubDate', $n->published_at->toRfc2822String(), $item);
            }
            $text('category', $n->categoryLabel(), $item);
            $text('description', $n->excerpt ?: str($n->body)->limit(300)->toString(), $item);
            $channel->appendChild($item);
        }

        return response($doc->saveXML(), 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

    /** Retire les caractères interdits en XML 1.0. */
    private function clean(string $value): string
    {
        return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? '';
    }
}
