<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Refonte C (#49) : documents téléchargeables (PDF / DOCX, 10 Mo). Disque public. */
class DocumentAdminController extends Controller
{
    public function index()
    {
        return view('v2.pages.admin.documents.index', [
            'documents' => Document::orderBy('category')->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function create()
    {
        return view('v2.pages.admin.documents.form', ['document' => new Document(['category' => Document::CATEGORY_OTHER])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $file = $request->file('file');
        $data['path'] = $file->store('documents', 'public');
        $data['size'] = $file->getSize();
        unset($data['file']);
        Document::create($data);

        return redirect()->route('admin.documents.index')->with('success', 'Document ajouté.');
    }

    public function edit(Document $document)
    {
        return view('v2.pages.admin.documents.form', ['document' => $document]);
    }

    public function update(Request $request, Document $document)
    {
        $data = $this->validated($request, false);
        unset($data['file']);
        if ($file = $request->file('file')) {
            $old = $document->path;
            $data['path'] = $file->store('documents', 'public');
            $data['size'] = $file->getSize();
            $document->update($data);
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        } else {
            $document->update($data);
        }

        return redirect()->route('admin.documents.index')->with('success', 'Document modifié.');
    }

    public function destroy(Document $document)
    {
        $path = $document->path;
        $document->delete();
        if ($path) {
            Storage::disk('public')->delete($path);
        }

        return redirect()->route('admin.documents.index')->with('success', 'Document supprimé.');
    }

    private function validated(Request $request, bool $fileRequired): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:190'],
            'category' => ['required', Rule::in(array_keys(Document::CATEGORIES))],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'file' => [$fileRequired ? 'required' : 'nullable', 'file', 'mimes:pdf,docx', 'max:10240'],
        ], [
            'file.mimes' => 'Le fichier doit être un PDF ou un document Word (.docx).',
            'file.max' => 'Le fichier ne doit pas dépasser 10 Mo.',
            'file.required' => 'Choisissez un fichier.',
        ]);
        $data['position'] = (int) ($data['position'] ?? 0);

        return $data;
    }
}
