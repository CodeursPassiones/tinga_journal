<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Committee;
use App\Models\CommitteeMember;
use Illuminate\Http\Request;

/** Refonte C (#49) : membres des comités. */
class CommitteeAdminController extends Controller
{
    public function index()
    {
        $this->ensureCommittees();

        return view('v2.pages.admin.committees.index', [
            'committees' => Committee::with('members')->orderBy('position')->get(),
        ]);
    }

    public function create(Request $request)
    {
        $this->ensureCommittees();

        return view('v2.pages.admin.committees.form', [
            'member' => new CommitteeMember(['committee_id' => $request->query('committee')]),
            'committees' => Committee::orderBy('position')->get(),
        ]);
    }

    public function store(Request $request)
    {
        CommitteeMember::create($this->validated($request));

        return redirect()->route('admin.committees.index')->with('success', 'Membre ajouté.');
    }

    public function edit(CommitteeMember $member)
    {
        return view('v2.pages.admin.committees.form', [
            'member' => $member,
            'committees' => Committee::orderBy('position')->get(),
        ]);
    }

    public function update(Request $request, CommitteeMember $member)
    {
        $member->update($this->validated($request));

        return redirect()->route('admin.committees.index')->with('success', 'Membre modifié.');
    }

    public function destroy(CommitteeMember $member)
    {
        $member->delete();

        return redirect()->route('admin.committees.index')->with('success', 'Membre supprimé.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'committee_id' => ['required', 'exists:committees,id'],
            'name' => ['required', 'string', 'max:190'],
            'title' => ['nullable', 'string', 'max:190'],
            'function' => ['nullable', 'string', 'max:190'],
            'institution' => ['nullable', 'string', 'max:190'],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);
        $data['position'] = (int) ($data['position'] ?? 0);

        return $data;
    }

    /** Crée les trois comités s'ils manquent (sans toucher aux existants). */
    private function ensureCommittees(): void
    {
        $i = 0;
        foreach (Committee::KEYS as $key => $name) {
            Committee::firstOrCreate(['key' => $key], ['name' => $name, 'position' => ++$i]);
        }
    }
}
