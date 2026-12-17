<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FileWebController extends Controller
{
    public function download(Request $request, $id)
    {
        $file = File::findOrFail($id);

        // Seuls les fichiers d'articles publiés sont publics ; l'admin peut prévisualiser les autres.
        // 404 (et non 403) pour ne pas révéler l'existence du fichier.
        $user = auth()->user();
        $estAdmin = $user && $user->hasAnyRole(['admin', 'manager']);
        if (! $file->isVisibleTo($user)) {
            abort(404);
        }

        // Nom proposé au téléchargement : nom d'origine du téléversement, sinon nom du fichier stocké.
        $nom = trim(basename(str_replace('\\', '/', (string) $file->name))) ?: basename((string) $file->path);
        if (! str_ends_with(strtolower($nom), '.pdf') && str_contains(strtolower((string) $file->mime_type), 'pdf')) {
            $nom .= '.pdf';
        }
        $nomAscii = str_replace(['"', '\\', '%'], '', \Illuminate\Support\Str::ascii($nom)) ?: 'document.pdf';

        $inline = $estAdmin && $request->boolean('inline');
        $headers = ['Content-Type' => $file->mime_type ?: 'application/pdf'];

        // 1. Copie privée (storage/app/articles/pdf).
        $prive = $file->safePrivatePath();
        if ($prive && Storage::disk('local')->exists($prive)) {
            $chemin = Storage::disk('local')->path($prive);
        } else {
            // 2. Repli : ancien fichier public, lu par PHP.
            $chemin = $file->legacyPublicFullPath();
        }

        // 3. Introuvable : 404 propre.
        if (! $chemin) {
            abort(404);
        }

        // Aperçu intégré (?inline=1) réservé aux administrateurs/gestionnaires ; le public télécharge.
        if ($inline) {
            return response()->file($chemin, $headers + [
                'Content-Disposition' => 'inline; filename="'.$nomAscii.'"',
            ]);
        }

        return response()->download($chemin, $nomAscii, $headers);
    }

    /**
     * Anciennes URLs /storage/files/articles/<nom> (indexées par les moteurs, Google Scholar) :
     * le serveur web les confie à Laravel (public/.htaccess). Redirection permanente vers la route
     * contrôlée si l'article est visible, sinon 404.
     */
    public function legacy(string $name)
    {
        if ($name === '' || str_contains($name, '..') || str_contains($name, '/') || str_contains($name, '\\')) {
            abort(404);
        }
        $file = File::where('path', '/storage/files/articles/'.$name)->first();
        if (! $file || ! $file->isVisibleTo(auth()->user())) {
            abort(404);
        }

        return redirect()->route('web.files.download', $file->id, 301);
    }
}
