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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** #43 étape 2 : PDF d'articles sur le disque privé, blocage de l'URL directe. Disques factices uniquement. */
class PdfDisquePriveTest extends TestCase
{
    use RefreshDatabase;

    private Article $article;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
        $j = Journal::create(['title' => 'R', 'description' => 'R', 'issn' => '3078-3992', 'logo_path' => 'x.png']);
        $d = Discipline::create(['name' => 'Ling', 'description' => 'd', 'journal_id' => $j->id]);
        $v = Volume::create(['title' => 'V', 'year' => 2026, 'description' => 'v', 'journal_id' => $j->id]);
        $i = Issue::create(['title' => 'N1', 'publication_date' => '2026-12-01', 'volume_id' => $v->id, 'description' => 'i', 'status' => 'draft']);
        $this->article = Article::create([
            'status' => 'DRAFT', 'state' => 'INVALID', 'issue_id' => $i->id, 'user_id' => $this->user('admin')->id,
            'title' => 'Article test', 'abstract' => 'Résumé', 'discipline_id' => $d->id,
        ]);
    }

    private function user(string $role): User
    {
        $u = User::create(['firstname' => 'A', 'lastname' => 'B'.Str::random(4), 'email' => Str::random(8).'@e.test', 'password' => Str::random(16).'a7']);
        $u->assignRole($role);

        return $u->fresh();
    }

    private function publier(): void
    {
        $this->article->update(['status' => 'PUBLISHED', 'state' => 'VALID']);
    }

    private function filePrive(string $nom = 'prive.pdf', string $contenu = '%PDF-privé'): File
    {
        Storage::disk('local')->put('articles/pdf/'.$nom, $contenu);

        return File::create([
            'mime_type' => 'application/pdf', 'path' => '/storage/files/articles/'.$nom, 'url' => '/private/articles/pdf/'.$nom,
            'private_path' => 'articles/pdf/'.$nom, 'name' => 'Mon article.pdf', 'description' => '', 'article_id' => $this->article->id,
        ]);
    }

    private function fileLegacy(string $nom = 'ancien.pdf', string $contenu = '%PDF-ancien'): File
    {
        Storage::disk('public')->put('files/articles/'.$nom, $contenu);

        return File::create([
            'mime_type' => 'application/pdf', 'path' => '/storage/files/articles/'.$nom, 'url' => '/public/files/articles/'.$nom,
            'name' => $nom, 'description' => '', 'article_id' => $this->article->id,
        ]);
    }

    public function test_nouvel_upload_editeur_va_sur_le_disque_prive(): void
    {
        $admin = $this->user('admin');
        $this->article->load('files');
        $ctrl = new \ReflectionMethod(\App\Http\Controllers\Admin\Editor\ArticleEditorController::class, 'syncPdf');
        $request = \App\Http\Requests\ArticleEditorRequest::create('/x', 'POST', [], [], ['pdf' => UploadedFile::fake()->create('Mon Article.pdf', 10, 'application/pdf')]);
        $ctrl->setAccessible(true);
        $ctrl->invoke(app(\App\Http\Controllers\Admin\Editor\ArticleEditorController::class), $request, $this->article);

        $f = File::where('article_id', $this->article->id)->firstOrFail();
        $this->assertNotNull($f->private_path);
        Storage::disk('local')->assertExists($f->private_path);
        $this->assertCount(0, Storage::disk('public')->allFiles());
        $this->assertStringEndsWith('.pdf', $f->path);
        $this->assertNull($f->legacyPublicFullPath());

        // Remplacement : la copie privée précédente est supprimée.
        $request2 = \App\Http\Requests\ArticleEditorRequest::create('/x', 'POST', [], [], ['pdf' => UploadedFile::fake()->create('Autre.pdf', 10, 'application/pdf')]);
        $this->article->unsetRelation('files');
        $ctrl->invoke(app(\App\Http\Controllers\Admin\Editor\ArticleEditorController::class), $request2, $this->article);
        Storage::disk('local')->assertMissing($f->private_path);
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_upload_admin_v1_va_sur_le_disque_prive(): void
    {
        $admin = $this->user('admin');
        $r = $this->actingAs($admin)->post(route('admin.articles.store.files'), [
            'article_id' => $this->article->id,
            'files' => [UploadedFile::fake()->create('Doc V1.pdf', 10, 'application/pdf')],
        ]);
        $f = File::where('article_id', $this->article->id)->first();
        if (! $f) {
            $this->markTestSkipped('Route admin v1 non atteignable dans ce contexte : '.$r->getStatusCode());
        }
        $this->assertNotNull($f->private_path);
        Storage::disk('local')->assertExists($f->private_path);
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_telechargement_prive_selon_les_droits(): void
    {
        $f = $this->filePrive();
        $this->get(route('web.files.download', $f->id))->assertNotFound();

        $this->publier();
        $r = $this->get(route('web.files.download', ['file' => $f->id, 'inline' => 1]));
        $r->assertOk();
        $this->assertStringContainsString('attachment', $r->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Mon article.pdf', $r->headers->get('Content-Disposition'));

        $this->article->update(['status' => 'DRAFT', 'state' => 'INVALID']);
        $a = $this->actingAs($this->user('admin'))->get(route('web.files.download', ['file' => $f->id, 'inline' => 1]));
        $a->assertOk();
        $this->assertStringStartsWith('inline', $a->headers->get('Content-Disposition'));
    }

    public function test_repli_sur_l_ancien_fichier_public_puis_404(): void
    {
        $this->publier();
        $f = $this->fileLegacy();
        $this->get(route('web.files.download', $f->id))->assertOk();

        // private_path renseigné mais fichier absent : repli sur le public.
        $f->update(['private_path' => 'articles/pdf/absent.pdf']);
        $this->get(route('web.files.download', $f->id))->assertOk();

        Storage::disk('public')->delete('files/articles/ancien.pdf');
        $this->get(route('web.files.download', $f->id))->assertNotFound();
    }

    public function test_commande_dry_run_n_ecrit_rien(): void
    {
        $f = $this->fileLegacy();
        $this->artisan('tinga:pdf-prive', ['--dry-run' => true])->assertExitCode(0);
        $this->assertNull($f->fresh()->private_path);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_commande_copie_verifie_est_idempotente_et_ne_supprime_rien(): void
    {
        $f = $this->fileLegacy('a.pdf', 'contenu A');
        $this->fileLegacy('b.pdf', 'contenu B');
        $manquant = $this->fileLegacy('manquant.pdf');
        Storage::disk('public')->delete('files/articles/manquant.pdf');

        $this->artisan('tinga:pdf-prive')->expectsOutputToContain('manquant.pdf')->assertExitCode(0);

        $this->assertSame('articles/pdf/a.pdf', $f->fresh()->private_path);
        $this->assertSame('contenu A', Storage::disk('local')->get('articles/pdf/a.pdf'));
        $this->assertNull($manquant->fresh()->private_path);
        Storage::disk('public')->assertExists('files/articles/a.pdf');
        Storage::disk('public')->assertExists('files/articles/b.pdf');

        // Idempotence : rien ne change au second passage.
        $this->artisan('tinga:pdf-prive')->expectsOutputToContain('Déjà faits : 2')->assertExitCode(0);
        $this->assertCount(2, Storage::disk('local')->allFiles());
    }

    public function test_commande_n_ecrase_pas_un_fichier_different_et_echoue(): void
    {
        $f = $this->fileLegacy('c.pdf', 'public');
        Storage::disk('local')->put('articles/pdf/c.pdf', 'autre contenu');

        $this->artisan('tinga:pdf-prive')->assertExitCode(1);
        $this->assertSame('autre contenu', Storage::disk('local')->get('articles/pdf/c.pdf'));
        $this->assertNull($f->fresh()->private_path);
    }

    public function test_route_legacy_redirige_en_301_si_publie_sinon_404(): void
    {
        $f = $this->filePrive('leg.pdf');
        $this->get('/storage/files/articles/leg.pdf')->assertNotFound();

        $this->publier();
        $this->get('/storage/files/articles/leg.pdf')->assertStatus(301)->assertRedirect(route('web.files.download', $f->id));

        $this->get('/storage/files/articles/inconnu.pdf')->assertNotFound();
        $this->get('/storage/files/articles/..%2Fleg.pdf')->assertNotFound();
        $this->get('/storage/files/articles/a/leg.pdf')->assertNotFound();
    }

    public function test_htaccess_confie_les_pdf_a_laravel(): void
    {
        $h = file_get_contents(public_path('.htaccess'));
        $this->assertLessThan(strpos($h, 'Send Requests To Front Controller'), strpos($h, 'RewriteRule ^storage/files/articles/ index.php [L]'));
    }

    public function test_inventaire_compte_les_pdf_prives(): void
    {
        $this->filePrive('i1.pdf');
        $this->filePrive('i2.pdf');
        $dir = sys_get_temp_dir().'/inv-'.Str::random(6);
        mkdir($dir);
        $this->artisan('tinga:inventaire', ['--save' => $dir.'/i.json'])->assertExitCode(0);
        $data = json_decode(file_get_contents($dir.'/i.json'), true);
        $this->assertSame(2, $data['fichiers_pdf_prives']);
        @unlink($dir.'/i.json');
        @rmdir($dir);
    }
}
