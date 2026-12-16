<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Discipline;
use App\Models\File;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\User;
use App\Models\Volume;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** #43 étape 1 : les PDF d'articles passent par web.files.download, jamais par /storage. */
class PdfParLaRouteTest extends TestCase
{
    use RefreshDatabase;

    private Article $article;
    private File $file;
    private string $physique;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $j = Journal::create(['title' => 'R', 'description' => 'R', 'issn' => '3078-3992', 'logo_path' => 'x.png']);
        $d = Discipline::create(['name' => 'Ling', 'description' => 'd', 'journal_id' => $j->id]);
        $v = Volume::create(['title' => 'V', 'year' => 2026, 'description' => 'v', 'journal_id' => $j->id]);
        $i = Issue::create(['title' => 'N1', 'publication_date' => '2026-12-01', 'volume_id' => $v->id, 'description' => 'i', 'status' => 'draft']);
        $this->article = Article::create([
            'status' => 'DRAFT', 'state' => 'INVALID', 'issue_id' => $i->id, 'user_id' => $this->user('admin')->id,
            'title' => 'Article test', 'abstract' => 'Résumé', 'discipline_id' => $d->id,
        ]);
        $nom = 'test-pdf-route-'.Str::random(6).'.pdf';
        $this->physique = public_path('storage/files/articles/'.$nom);
        @mkdir(dirname($this->physique), 0777, true);
        file_put_contents($this->physique, '%PDF-1.4 test');
        Storage::disk('local')->put('public/files/articles/'.$nom, '%PDF-1.4 test');
        $this->file = File::create([
            'mime_type' => 'application/pdf', 'path' => '/storage/files/articles/'.$nom,
            'url' => '/public/files/articles/'.$nom, 'name' => 'a.pdf', 'description' => '', 'article_id' => $this->article->id,
        ]);
    }

    protected function tearDown(): void
    {
        @unlink($this->physique);
        Storage::disk('local')->delete('public/files/articles/'.basename($this->physique));
        parent::tearDown();
    }

    private function user(string $role): User
    {
        $u = User::create(['firstname' => 'A', 'lastname' => 'B'.Str::random(4), 'email' => Str::random(8).'@e.test', 'password' => Str::random(16).'a7']);
        $u->assignRole($role);

        return $u->fresh();
    }

    public function test_visiteur_404_sur_article_non_publie_et_admin_voit_le_pdf_inline(): void
    {
        $this->get(route('web.files.download', $this->file->id))->assertNotFound();

        $r = $this->actingAs($this->user('admin'))->get(route('web.files.download', ['file' => $this->file->id, 'inline' => 1]));
        $r->assertOk();
        $this->assertStringStartsWith('inline', $r->headers->get('Content-Disposition'));

        $m = $this->actingAs($this->user('manager'))->get(route('web.files.download', $this->file->id));
        $m->assertOk();
        $this->assertStringContainsString('attachment', $m->headers->get('Content-Disposition'));
    }

    public function test_public_telecharge_en_piece_jointe_apres_publication_meme_avec_inline(): void
    {
        $this->article->update(['status' => 'PUBLISHED', 'state' => 'VALID']);
        $r = $this->get(route('web.files.download', ['file' => $this->file->id, 'inline' => 1]));
        $r->assertOk();
        $this->assertStringContainsString('attachment', $r->headers->get('Content-Disposition'));
    }

    public function test_les_vues_admin_et_publique_v1_n_exposent_pas_l_url_storage(): void
    {
        $this->article->update(['status' => 'PUBLISHED', 'state' => 'VALID']);
        $route = route('web.files.download', $this->file->id);
        $html = $this->get(route('web.articles.show', $this->article->id))->getContent();
        $this->assertStringNotContainsString('/storage/files/articles', $html);
        $this->assertStringContainsString($route, $html);
    }
}
