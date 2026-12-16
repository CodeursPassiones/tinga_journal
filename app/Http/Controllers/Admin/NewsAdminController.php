<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Call;
use App\Models\Issue;
use App\Models\News;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Refonte A (#47) : administration v2 des actualités (admin et manager). */
class NewsAdminController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('statut');
        $news = News::query()
            ->when(in_array($status, [News::STATUS_DRAFT, News::STATUS_PUBLISHED], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->paginate(15)->withQueryString();

        return view('v2.pages.admin.news.index', compact('news', 'status'));
    }

    public function create()
    {
        return view('v2.pages.admin.news.form', $this->formData(new News(['status' => News::STATUS_DRAFT, 'category' => News::CATEGORY_INSTITUTIONAL])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $news = new News($data);
        $news->user_id = $request->user()->id;
        $this->applyPublication($news);
        if ($request->hasFile('image')) {
            $news->image_path = $request->file('image')->store('news', 'public');
        }
        $news->save();

        return redirect()->route('admin.news.edit', $news)->with('flash', 'Actualité créée.');
    }

    public function edit(News $news)
    {
        return view('v2.pages.admin.news.form', $this->formData($news));
    }

    public function update(Request $request, News $news): RedirectResponse
    {
        $news->fill($this->validated($request));
        $this->applyPublication($news);
        if ($request->boolean('remove_image') && $news->image_path) {
            Storage::disk('public')->delete($news->image_path);
            $news->image_path = null;
        }
        if ($request->hasFile('image')) {
            if ($news->image_path) {
                Storage::disk('public')->delete($news->image_path);
            }
            $news->image_path = $request->file('image')->store('news', 'public');
        }
        $news->save();

        return redirect()->route('admin.news.edit', $news)->with('flash', 'Actualité enregistrée.');
    }

    public function toggle(News $news): RedirectResponse
    {
        $news->status = $news->status === News::STATUS_PUBLISHED ? News::STATUS_DRAFT : News::STATUS_PUBLISHED;
        $this->applyPublication($news);
        $news->save();

        return redirect()->back()->with('flash', $news->status === News::STATUS_PUBLISHED ? 'Actualité publiée.' : 'Actualité repassée en brouillon.');
    }

    public function destroy(News $news): RedirectResponse
    {
        if ($news->image_path) {
            Storage::disk('public')->delete($news->image_path);
        }
        $news->delete();

        return redirect()->route('admin.news.index')->with('flash', 'Actualité supprimée.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(News::CATEGORIES))],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:50000'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'image_credit' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in([News::STATUS_DRAFT, News::STATUS_PUBLISHED])],
            'published_at' => ['nullable', 'date'],
            'issue_id' => ['nullable', 'integer', 'exists:issues,id'],
            'call_id' => ['nullable', 'integer', 'exists:calls,id'],
        ], [], [
            'title' => 'titre', 'category' => 'catégorie', 'excerpt' => 'extrait', 'body' => 'corps',
            'image' => 'image', 'image_credit' => "crédit de l'image", 'published_at' => 'date de publication',
            'issue_id' => 'numéro lié', 'call_id' => 'appel lié', 'status' => 'statut',
        ]);
    }

    /** Une actualité publiée sans date reçoit « maintenant ». */
    private function applyPublication(News $news): void
    {
        if ($news->status === News::STATUS_PUBLISHED && ! $news->published_at) {
            $news->published_at = now();
        }
    }

    private function formData(News $news): array
    {
        return [
            'item' => $news,
            'issues' => Issue::with('volume')->orderByDesc('id')->get(),
            'calls' => Call::orderByDesc('id')->get(['id', 'title']),
        ];
    }
}
