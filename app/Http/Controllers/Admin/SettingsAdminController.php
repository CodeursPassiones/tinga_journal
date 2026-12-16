<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JournalSetting;
use App\Support\LegalTexts;
use Illuminate\Http\Request;

/** Refonte C (#49) : paramètres de la revue (rédaction en chef). */
class SettingsAdminController extends Controller
{
    /** clé => [libellé, type, règle] */
    public const FIELDS = [
        'journal.presentation' => ['Présentation', 'markdown', 'max:20000'],
        'journal.editorial_line' => ['Ligne éditoriale', 'markdown', 'max:20000'],
        'journal.publisher' => ['Éditeur', 'text', 'max:255'],
        'journal.issn' => ['ISSN', 'text', 'max:20'],
        'journal.address' => ['Adresse', 'text', 'max:500'],
        'journal.email' => ['Courriel de la revue', 'email', 'max:190'],
        'journal.phones' => ['Téléphones (un par ligne)', 'lines', 'max:1000'],
        'journal.languages' => ['Langues de publication', 'text', 'max:255'],
        'journal.ethics' => ['Éthique', 'markdown', 'max:20000'],
        'journal.terms' => ['Conditions d\'utilisation', 'markdown', 'max:50000'],
        'journal.privacy' => ['Politique de confidentialité', 'markdown', 'max:50000'],
    ];

    public function index()
    {
        $values = [];
        foreach (self::FIELDS as $key => [$label, $type]) {
            $v = match ($key) {
                'journal.terms' => LegalTexts::terms(),
                'journal.privacy' => LegalTexts::privacy(),
                default => tinga_setting($key, ''),
            };
            $values[$key] = is_array($v) ? implode("\n", $v) : (string) $v;
        }

        return view('v2.pages.admin.settings.index', ['fields' => self::FIELDS, 'values' => $values]);
    }

    public function update(Request $request)
    {
        $rules = [];
        foreach (self::FIELDS as $key => [$label, $type, $rule]) {
            $rules[$this->field($key)] = ['nullable', 'string', $rule] + ($type === 'email' ? [3 => 'email'] : []);
        }
        $data = $request->validate($rules);

        foreach (self::FIELDS as $key => [$label, $type]) {
            $value = trim((string) ($data[$this->field($key)] ?? ''));
            if ($type === 'lines') {
                $value = array_values(array_filter(array_map('trim', preg_split('/\R/', $value))));
                $value = $value === [] ? '' : $value;
            }
            JournalSetting::put($key, $value);
        }

        return redirect()->route('admin.settings.index')->with('success', 'Paramètres enregistrés.');
    }

    /** Nom de champ de formulaire (le point d'une clé est réécrit par PHP). */
    private function field(string $key): string
    {
        return str_replace('.', '_', $key);
    }
}
