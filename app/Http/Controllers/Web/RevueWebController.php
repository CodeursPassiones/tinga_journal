<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Call;
use App\Models\Committee;
use App\Models\Document;
use App\Support\LegalTexts;
use Illuminate\Support\Str;

/** Refonte C (#49) : La revue, Instructions, Soumettre, pages légales. */
class RevueWebController extends Controller
{
    public function about()
    {
        $committees = Committee::with('members')->orderBy('position')->get();
        $md = fn ($key) => Str::markdown((string) tinga_setting($key, ''), ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        return view('v2.pages.web.revue.about', [
            'committees' => $committees,
            'presentation' => $md('journal.presentation'),
            'editorialLine' => $md('journal.editorial_line'),
            'ethics' => $md('journal.ethics'),
            'doiPrefix' => trim((string) config('tinga.doi_prefix')),
        ]);
    }

    public function instructions()
    {
        $docs = Document::orderBy('position')->orderBy('id')->get()->groupBy('category');

        return view('v2.pages.web.revue.instructions', ['docs' => $docs]);
    }

    public function submitInfo()
    {
        $call = Call::open()->orderByRaw('deadline is null')->orderBy('deadline')->first();

        return view('v2.pages.web.revue.submit', ['call' => $call]);
    }

    public function terms()
    {
        return view('v2.pages.web.legal.show', [
            'title' => 'Conditions d\'utilisation',
            'html' => LegalTexts::render(LegalTexts::terms()),
        ]);
    }

    public function privacy()
    {
        return view('v2.pages.web.legal.show', [
            'title' => 'Politique de confidentialité',
            'html' => LegalTexts::render(LegalTexts::privacy()),
        ]);
    }
}
