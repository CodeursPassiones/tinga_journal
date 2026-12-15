<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Volume;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VolumeAdminController extends Controller
{
    private const YEAR_RULES = 'required|integer|digits:4|between:1900,2100';

    private const YEAR_MESSAGES = [
        'year.required' => "L'année est obligatoire.",
        'year.integer' => "L'année doit être un nombre à 4 chiffres.",
        'year.digits' => "L'année doit être un nombre à 4 chiffres.",
        'year.between' => "L'année doit être comprise entre 1900 et 2100.",
    ];

    public function index(Request $request)
    {
        try {
            $search = $request->input('search');

            $sortOrder = $request->input('sort_order', 'desc'); // Par défaut ascendant
            $sortBy = $request->input('sort_by', 'year'); // Par défaut tri par titre
            $limit = $request->input('limit', 5); // Par défaut 6 articles par page
            $query = Volume::with(['journal']);

            if ($search) {
                $query->insensitiveLike('year', $search)
                ->orWhere(function ($q) use ($search) {
                    $q->insensitiveLike('title', $search);
                });
                // dd($search);
                // $query->where('title', 'ILIKE', '%'.$search.'%');
                // $query->orWhere('year', 'ILIKE', '%'.$search.'%');
            }

            // Application du tri
            $query->orderBy($sortBy, $sortOrder);

            // Paginer les résultats
            $volumes = $query->paginate($limit);

            $journal = Journal::first();

            return view(tg_view('pages.admin.volumes.index'), compact('journal', 'volumes', 'sortOrder'));
        } catch (\Throwable $th) {
            // throw $th;
            // throw $th;
            dd($th->getMessage());

            return view('errors.500');
        }
    }

    public function store(Request $request)
    {
        try {
            $this->validate($request, [
                'title' => 'required|max:20',
                'year' => self::YEAR_RULES,

                'journal_id' => 'required|exists:journals,id',
            ], self::YEAR_MESSAGES);

            $volume = Volume::create([
                'title' => $request->input('title'),
                'year' => $request->input('year'),
                'journal_id' => $request->input('journal_id'),
            ]);

            return response()->json(['message' => "Le volume du {$volume->year} a été ajouter avec succès", 'ok' => true]);
        } catch (ValidationException $e) {
            return response()->json(['ok' => false, 'message' => collect($e->errors())->flatten()->first()]);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
            // return response()->json(['ok' => false, 'message' => 'Une erreur s\'est produite. Veuillez réessayer.']);
        }
    }

    public function update(Request $request)
    {
        try {
            $this->validate($request, [
                'title' => 'required|max:20',
                'year' => self::YEAR_RULES,

                'volume_id' => 'required|exists:volumes,id',
            ], self::YEAR_MESSAGES);
            $volume_id = $request->input('volume_id');
            $volume = Volume::find($volume_id);
            $volume->update([
                'title' => $request->input('title'),
                'year' => $request->input('year'),
            ]);

            return response()->json(['message' => 'Le volume  a été mis à jour avec succès', 'ok' => true]);
        } catch (ValidationException $e) {
            return response()->json(['ok' => false, 'message' => collect($e->errors())->flatten()->first()]);
        } catch (ValidationException $e) {
            return response()->json(['ok' => false, 'message' => collect($e->errors())->flatten()->first()]);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

            // return response()->json(['ok' => false, 'message' => 'Une erreur s\'est produite. Veuillez réessayer.']);
        }
    }

    public function destroy(string $id)
    {
        try {
            $volume_id = $id;

            $volumeHasIssue = Issue::where('volume_id', $volume_id)->exists();

            if ($volumeHasIssue) {
                return response()->json(['ok' => false, 'message' => 'Le volume est associé à des numéros et ne peut pas être supprimé.']);
            }

            DB::table('volumes')->where('id', $volume_id)->delete();

            return response()->json(['ok' => true, 'message' => 'Le volume a été supprimé avec succès.']);
        } catch (\Throwable $th) {
            return response()->json(['ok' => false, 'message' => $th->getMessage()]);
        }
    }
}
