<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Call;
use App\Models\Issue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Refonte A (#47) : administration v2 des appels à contributions (admin et manager). */
class CallAdminController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('statut');
        $calls = Call::query()
            ->when(isset(Call::STATUSES[$status]), fn ($q) => $q->where('status', $status))
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->paginate(15)->withQueryString();

        return view('v2.pages.admin.calls.index', compact('calls', 'status'));
    }

    public function create()
    {
        return view('v2.pages.admin.calls.form', $this->formData(new Call(['status' => Call::STATUS_DRAFT])));
    }

    public function store(Request $request): RedirectResponse
    {
        $call = new Call($this->validated($request));
        $this->applyPublication($call);
        if ($request->hasFile('pdf')) {
            $call->pdf_path = $request->file('pdf')->store('calls', 'public');
        }
        $call->save();

        return redirect()->route('admin.calls.edit', $call)->with('flash', 'Appel créé.');
    }

    public function edit(Call $call)
    {
        return view('v2.pages.admin.calls.form', $this->formData($call));
    }

    public function update(Request $request, Call $call): RedirectResponse
    {
        $call->fill($this->validated($request));
        $this->applyPublication($call);
        if ($request->boolean('remove_pdf') && $call->pdf_path) {
            Storage::disk('public')->delete($call->pdf_path);
            $call->pdf_path = null;
        }
        if ($request->hasFile('pdf')) {
            if ($call->pdf_path) {
                Storage::disk('public')->delete($call->pdf_path);
            }
            $call->pdf_path = $request->file('pdf')->store('calls', 'public');
        }
        $call->save();

        return redirect()->route('admin.calls.edit', $call)->with('flash', 'Appel enregistré.');
    }

    public function toggle(Call $call): RedirectResponse
    {
        $call->status = $call->status === Call::STATUS_PUBLISHED ? Call::STATUS_DRAFT : Call::STATUS_PUBLISHED;
        $this->applyPublication($call);
        $call->save();

        return redirect()->back()->with('flash', $call->status === Call::STATUS_PUBLISHED ? 'Appel publié.' : 'Appel repassé en brouillon.');
    }

    public function destroy(Call $call): RedirectResponse
    {
        if ($call->pdf_path) {
            Storage::disk('public')->delete($call->pdf_path);
        }
        $call->delete();

        return redirect()->route('admin.calls.index')->with('flash', 'Appel supprimé.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'body' => ['required', 'string', 'max:50000'],
            'theme' => ['nullable', 'string', 'max:255'],
            'deadline' => ['nullable', 'date'],
            'issue_id' => ['nullable', 'integer', 'exists:issues,id'],
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:10240'],
            'status' => ['required', Rule::in(array_keys(Call::STATUSES))],
        ], [], [
            'title' => 'titre', 'summary' => 'résumé', 'body' => 'texte', 'theme' => 'thème',
            'deadline' => 'date limite', 'issue_id' => 'numéro visé', 'pdf' => 'PDF', 'status' => 'statut',
        ]);
    }

    private function applyPublication(Call $call): void
    {
        if ($call->status !== Call::STATUS_DRAFT && ! $call->published_at) {
            $call->published_at = now();
        }
    }

    private function formData(Call $call): array
    {
        return ['item' => $call, 'issues' => Issue::with('volume')->orderByDesc('id')->get()];
    }
}
