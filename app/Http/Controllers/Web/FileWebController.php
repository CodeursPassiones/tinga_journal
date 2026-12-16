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
        // Récupérer le fichier par son ID
        $file = File::findOrFail($id);

        // Seuls les fichiers d'articles publiés sont publics ; l'admin peut prévisualiser les autres.
        // 404 (et non 403) pour ne pas révéler l'existence du fichier.
        $user = auth()->user();
        $estAdmin = $user && $user->hasAnyRole(['admin', 'manager']);
        if (!$estAdmin && !($file->article && $file->article->isPublished())) {
            abort(404);
        }

        // dd($file);
        // return response()->download(public_path($file->path));

        // Vérifier si le fichier existe sur le disque
        if (Storage::exists($file->url)) {
            // Aperçu intégré (?inline=1) réservé aux administrateurs/gestionnaires ; le public télécharge.
            if ($estAdmin && $request->boolean('inline')) {
                return response()->file(public_path($file->path), [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="'.addslashes(basename($file->path)).'"',
                ]);
            }

            return response()->download(public_path($file->path));
        } else {
            return redirect()->back()->withErrors('Fichier non trouvé.');
        }
    }
}
