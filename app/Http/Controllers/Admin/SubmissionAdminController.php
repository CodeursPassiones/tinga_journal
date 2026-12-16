<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Submission;
use Illuminate\Http\Request;

/** Refonte F (#52) : liste en lecture des soumissions reçues. Le circuit éditorial complet est le lot G. */
class SubmissionAdminController extends Controller
{
    public function index(Request $request)
    {
        $stage = $request->query('etape');
        $submissions = Submission::sent()->with('author', 'discipline', 'files')
            ->when(isset(Submission::STAGES[$stage]), fn ($q) => $q->where('stage', $stage))
            ->orderByDesc('submitted_at')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('v2.pages.admin.submissions.index', compact('submissions', 'stage'));
    }
}
