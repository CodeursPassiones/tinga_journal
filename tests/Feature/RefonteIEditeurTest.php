<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleUser;
use App\Models\Discipline;
use App\Models\File;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionEvent;
use App\Models\User;
use App\Models\Volume;
use App\Support\ArticleDrafter;
use App\Support\SubmissionWorkflow;
use Database\Seeders\RoleSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Refonte I (#55) : éditeur d'article, numéros, publication. */
class RefonteIEditeurTest extends TestCase
{
    use RefreshDatabase;

    private Volume $volume;
    private Discipline $discipline;
    private Issue $issue;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['tinga.design_v2' => true, 'tinga.doi_prefix' => '']);
        Storage::fake('public');
        Storage::fake('local');
        $journal = Journal::create(['title' => 'Tɩ́ɩ́ŋá', 'description' => 'R', 'issn' => '3078-3992', 'logo_path' => 'x.png']);
        $this->discipline = Discipline::create(['name' => 'Linguistique', 'description' => 'd', 'journal_id' => $journal->id]);
        $this->volume = Volume::create(['title' => 'Volume 2', 'year' => 2026, 'description' => 'v', 'journal_id' => $journal->id]);
        $this->issue = Issue::create(['title' => 'N1', 'publication_date' => '2026-12-01', 'volume_id' => $this->volume->id, 'description' => 'i', 'status' => 'draft']);
    }

    private function user(string $role, array $over = []): User
    {
        $u = User::create(array_merge([
            'firstname' => 'Ama', 'lastname' => ucfirst($role).Str::random(4),
            'email' => $role.Str::random(6).'@e.test', 'password' => Str::random(16).'a7',
        ], $over));
        $u->assignRole($role);

        return $u->fresh();
    }

    private function article(array $over = [], ?User $author = null): Article
    {
        $a = Article::create(array_merge([
            'status' => 'DRAFT', 'state' => 'INVALID', 'issue_id' => $this->issue->id, 'user_id' => $this->user('admin')->id,
            'title' => 'Article '.Str::random(4), 'abstract' => 'Résumé', 'discipline_id' => $this->discipline->id,
        ], $over));
        if ($author !== false) {
            ArticleUser::create(['article_id' => $a->id, 'user_id' => ($author ?? $this->user('author'))->id, 'role' => 'author', 'order' => 1]);
        }

        return $a;
    }

    /** Champs d'un formulaire du HTML rendu (comme un navigateur : champs nommés, cases cochées, hors fichiers et boutons). */
    private function formFields(string $html, string $actionContains): array
    {
        $doc = new DOMDocument();
        @$doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
        $xp = new DOMXPath($doc);
        $form = null;
        foreach ($xp->query('//form') as $f) {
            if (str_contains($f->getAttribute('action'), $actionContains)) {
                $form = $f;
                break;
            }
        }
        $this->assertNotNull($form, 'Formulaire introuvable : '.$actionContains);
        $pairs = [];
        foreach ($xp->query('.//input|.//select|.//textarea', $form) as $el) {
            $name = $el->getAttribute('name');
            if ($name === '') {
                continue;
            }
            $this->assertStringNotContainsString('.', $name, "Nom de champ en notation à points : $name");
            if ($el->nodeName === 'input') {
                $type = strtolower($el->getAttribute('type') ?: 'text');
                if (in_array($type, ['file', 'submit', 'button'], true) || (in_array($type, ['checkbox', 'radio'], true) && ! $el->hasAttribute('checked'))) {
                    continue;
                }
                $pairs[] = [$name, $el->getAttribute('value')];
            } elseif ($el->nodeName === 'textarea') {
                $pairs[] = [$name, $el->textContent];
            } else {
                $value = null;
                foreach ($xp->query('.//option', $el) as $opt) {
                    if ($value === null || $opt->hasAttribute('selected')) {
                        $value = $opt->getAttribute('value');
                    }
                    if ($opt->hasAttribute('selected')) {
                        break;
                    }
                }
                $pairs[] = [$name, (string) $value];
            }
        }
        parse_str(implode('&', array_map(fn ($p) => urlencode($p[0]).'='.urlencode($p[1]), $pairs)), $data);

        return [$data, $form->getAttribute('action')];
    }

    private function pdf(string $name = 'article.pdf', int $kb = 50): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, 'application/pdf');
    }

    // --- Éditeur d'article ------------------------------------------------------------------

    public function test_creation_d_un_article_par_le_formulaire_rendu_avec_auteurs_ordonnes(): void
    {
        Mail::fake();
        $manager = $this->user('manager');
        $existing = $this->user('author', ['firstname' => 'Kossi', 'lastname' => 'Existant', 'institution' => 'Université de Kara']);

        $html = $this->actingAs($manager)->get(route('admin.editor.create', ['issue_id' => $this->issue->id]))->assertOk()->getContent();
        $this->assertStringContainsString('name="authors[0][firstname]"', $html);
        $this->assertStringContainsString('name="authors[0][orcid]"', $html);
        $this->assertStringNotContainsString('authors.0', $html);
        $this->assertStringContainsString('_token', $html);

        [$data, $action] = $this->formFields($html, '/admin/editeur/articles');
        $this->assertSame((string) $this->issue->id, $data['issue_id']);
        $data = array_replace($data, [
            'title' => 'Les langues gur', 'title_en' => 'Gur languages', 'abstract' => 'Résumé FR', 'en_abstract' => 'Abstract',
            'keywords' => 'gur, kabiyè', 'discipline_id' => $this->discipline->id, 'language' => 'de', 'pages' => '12-34',
            'received_at' => '2026-01-10', 'accepted_at' => '2026-03-02', 'references' => 'Réf 1', 'citation' => 'Citation libre', 'body' => 'Texte **gras**',
        ]);
        // Auteur 1 : nouveau co-auteur (ordre 2) ; auteur 2 : compte existant (ordre 1).
        $data['authors'][0] = ['user_id' => '', 'firstname' => 'Yawa', 'lastname' => 'Nouvelle', 'email' => 'yawa@exemple.test', 'affiliation' => 'Institut X', 'orcid' => 'https://orcid.org/0000-0002-1825-0097', 'order' => '2'];
        $data['authors'][1] = ['user_id' => (string) $existing->id, 'affiliation' => 'Univ Kara', 'orcid' => '', 'order' => '1'];

        $this->post($action, $data)->assertSessionHasNoErrors()->assertRedirect();
        $article = Article::where('title', 'Les langues gur')->firstOrFail();

        $this->assertSame('DRAFT', $article->status);
        $this->assertSame('VALID', $article->state);
        $this->assertSame('de', $article->language);
        $this->assertSame('12-34', $article->pages);
        $this->assertSame('2026-03-02', $article->accepted_at->toDateString());
        $this->assertSame('Citation libre', $article->citation);
        $this->assertSame($manager->id, $article->user_id);
        $this->assertSame($this->issue->id, $article->issue_id);
        $this->assertFalse($article->isPublished());

        $links = ArticleUser::where('article_id', $article->id)->orderBy('order')->get();
        $this->assertCount(2, $links);
        $this->assertSame($existing->id, $links[0]->user_id);
        $this->assertSame('Univ Kara', $links[0]->affiliation);
        $new = User::where('email', 'yawa@exemple.test')->firstOrFail();
        $this->assertSame($new->id, $links[1]->user_id);
        $this->assertSame('0000-0002-1825-0097', $new->orcid);
        $this->assertSame(User::STATUS_INVITED, $new->status);
        $this->assertCount(0, $new->roles);
        $this->assertFalse(Hash::check('', $new->password));
        Mail::assertNothingSent();
    }

    public function test_modification_reordonnee_par_champ_numerique_et_par_fleches(): void
    {
        $admin = $this->user('admin');
        $a1 = $this->user('author', ['firstname' => 'A', 'lastname' => 'Un']);
        $a2 = $this->user('author', ['firstname' => 'B', 'lastname' => 'Deux']);
        $article = $this->article([], $a1);
        ArticleUser::create(['article_id' => $article->id, 'user_id' => $a2->id, 'role' => 'author', 'order' => 2]);

        $html = $this->actingAs($admin)->get(route('admin.editor.edit', $article))->assertOk()->getContent();
        [$data, $action] = $this->formFields($html, '/admin/editeur/articles/'.$article->id);
        $this->assertSame((string) $a1->id, $data['authors'][0]['user_id']);
        $this->assertSame((string) $a2->id, $data['authors'][1]['user_id']);

        // Champ numérique : l'auteur 2 passe devant.
        $data['authors'][0]['order'] = '5';
        $data['authors'][1]['order'] = '1';
        $this->post($action, $data)->assertSessionHasNoErrors();
        $this->assertSame([$a2->id, $a1->id], ArticleUser::where('article_id', $article->id)->orderBy('order')->pluck('user_id')->all());
        $this->assertSame([1, 2], ArticleUser::where('article_id', $article->id)->orderBy('order')->pluck('order')->all());

        // Flèche « monter » sur la deuxième ligne (sans JavaScript : bouton de soumission).
        [$data, $action] = $this->formFields($this->get(route('admin.editor.edit', $article))->getContent(), '/admin/editeur/articles/'.$article->id);
        $this->post($action, $data + ['author_move' => '1:up'])->assertSessionHasNoErrors();
        $this->assertSame([$a1->id, $a2->id], ArticleUser::where('article_id', $article->id)->orderBy('order')->pluck('user_id')->all());

        // Retrait d'un auteur.
        [$data, $action] = $this->formFields($this->get(route('admin.editor.edit', $article))->getContent(), '/admin/editeur/articles/'.$article->id);
        $this->post($action, $data + ['author_remove' => '0'])->assertSessionHasNoErrors();
        $this->assertSame([$a2->id], ArticleUser::where('article_id', $article->id)->pluck('user_id')->all());
        $this->assertNotNull(User::find($a1->id)); // le compte n'est pas supprimé
    }

    public function test_orcid_invalide_ou_deja_utilise_refuse(): void
    {
        $admin = $this->user('admin');
        $owner = $this->user('author', ['orcid' => '0000-0001-5109-3700']);
        $base = ['title' => 'T', 'issue_id' => $this->issue->id];

        $bad = $this->actingAs($admin)->post(route('admin.editor.store'), $base + ['authors' => [['firstname' => 'Z', 'lastname' => 'Z', 'orcid' => '0000-0002-1825-0098']]]);
        $bad->assertSessionHasErrors('authors.0.orcid');

        $dup = $this->post(route('admin.editor.store'), $base + ['authors' => [['firstname' => 'Z', 'lastname' => 'Z', 'orcid' => '0000-0001-5109-3700']]]);
        $dup->assertSessionHasErrors('authors.0.orcid');

        $this->post(route('admin.editor.store'), $base + ['authors' => [['user_id' => $owner->id, 'orcid' => '0000-0001-5109-3700']]])->assertSessionHasNoErrors();
        $this->assertSame(1, Article::where('title', 'T')->count());

        $this->post(route('admin.editor.store'), $base + ['authors' => [['firstname' => 'Z']]])->assertSessionHasErrors('authors.0.lastname');
    }

    public function test_pdf_validation_stockage_et_telechargement_controle(): void
    {
        $admin = $this->user('admin');
        $article = $this->article();
        $url = route('admin.editor.update', $article);
        $payload = ['title' => $article->title, 'issue_id' => $this->issue->id, 'authors' => [['user_id' => $article->articleUsers->first()->user_id]]];

        $this->actingAs($admin)->post($url, $payload + ['pdf' => UploadedFile::fake()->create('x.docx', 10, 'application/msword')])->assertSessionHasErrors('pdf');
        $this->post($url, $payload + ['pdf' => $this->pdf('gros.pdf', 25000)])->assertSessionHasErrors('pdf');
        $this->assertSame(0, File::count());

        $this->post($url, $payload + ['pdf' => $this->pdf('Mon Article.pdf')])->assertSessionHasNoErrors();
        $file = File::firstOrFail();
        $this->assertSame($article->id, $file->article_id);
        $this->assertSame('application/pdf', $file->mime_type);
        $this->assertStringStartsWith('/storage/files/articles/mon-article_', $file->path);
        // #43 : PDF sur le disque privé, aucun fichier public derrière path.
        $this->assertStringStartsWith('articles/pdf/mon-article_', $file->private_path);
        Storage::disk('local')->assertExists($file->private_path);
        Storage::disk('public')->assertMissing(Str::after($file->path, '/storage/'));

        // Brouillon : le téléchargement public est refusé (404), même pour un invité ou un auteur.
        auth()->logout();
        $this->get(route('web.files.download', $file->id))->assertNotFound();
        $this->actingAs($this->user('author'))->get(route('web.files.download', $file->id))->assertNotFound();

        // Remplacement : l'ancien fichier est retiré.
        $old = $file->private_path;
        $this->actingAs($admin)->post($url, $payload + ['pdf' => $this->pdf('nouveau.pdf')])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($old);
        $this->assertSame(1, File::count());

        // Après publication : plus de 404 (le fichier est servi depuis le disque privé).
        $article->update(['status' => 'PUBLISHED', 'state' => 'VALID']);
        auth()->logout();
        $this->get(route('web.files.download', File::first()->id))->assertOk();
    }

    public function test_un_brouillon_issu_d_une_soumission_s_ouvre_et_se_modifie(): void
    {
        $admin = $this->user('admin');
        $author = $this->user('author', ['institution' => 'Université A']);
        $s = Submission::factory()->create([
            'user_id' => $author->id, 'stage' => 'accepted', 'matricule' => 'TINGA-2026-0001', 'discipline_id' => $this->discipline->id,
            'title' => 'Titre soumis', 'abstract' => 'Résumé soumis', 'language' => 'fr', 'coauthors' => [], 'stage_changed_at' => now(), 'submitted_at' => now(),
        ]);
        $article = app(ArticleDrafter::class)->draft($s, $this->issue, $admin);
        $this->assertSame('DRAFT', $article->status);

        $this->actingAs($admin)->get(route('admin.editor.edit', $article))->assertOk()->assertSee('Titre soumis')->assertSee('Issu de la soumission');
        $this->get(route('admin.submissions.show', $s))->assertSee(route('admin.editor.edit', $article), false);

        [$data, $action] = $this->formFields($this->get(route('admin.editor.edit', $article))->getContent(), '/admin/editeur/articles/'.$article->id);
        $data['title'] = 'Titre corrigé';
        $data['pages'] = '1-10';
        $this->post($action, $data)->assertSessionHasNoErrors();
        $article->refresh();
        $this->assertSame('Titre corrigé', $article->title);
        $this->assertSame($s->id, $article->submission_id);
        $this->assertSame('DRAFT', $article->status);
        $this->assertSame('VALID', $article->state); // titre, résumé et auteur présents
        $this->assertSame(1, $article->articleUsers()->count());
    }

    public function test_changer_de_numero_place_l_article_en_dernier_et_un_article_publie_reste_publie(): void
    {
        $admin = $this->user('admin');
        $other = Issue::create(['title' => 'N2', 'publication_date' => '2026-12-02', 'volume_id' => $this->volume->id, 'description' => 'i', 'status' => 'draft']);
        $this->article(['order_in_issue' => 3], null);
        $published = $this->article(['status' => 'PUBLISHED', 'state' => 'VALID', 'issue_id' => $other->id, 'order_in_issue' => 1, 'publication_date' => '2026-01-01']);
        $payload = ['title' => 'Modifié', 'issue_id' => $this->issue->id];

        $this->actingAs($admin)->post(route('admin.editor.update', $published), $payload + ['authors' => [['user_id' => $published->articleUsers->first()->user_id]]])->assertSessionHasNoErrors();
        $published->refresh();
        $this->assertSame(4, $published->order_in_issue);
        $this->assertSame('PUBLISHED', $published->status);
        $this->assertSame('VALID', $published->state);
    }

    public function test_suppression_brouillon_confirmee_publie_refuse(): void
    {
        $admin = $this->user('admin');
        $draft = $this->article();
        $published = $this->article(['status' => 'PUBLISHED', 'state' => 'VALID']);

        $this->actingAs($admin)->post(route('admin.editor.destroy', $draft))->assertSessionHasErrors('confirm');
        $this->assertNotNull(Article::find($draft->id));

        $this->post(route('admin.editor.destroy', $published), ['confirm' => 1])->assertSessionHasErrors('article');
        $this->assertNotNull(Article::find($published->id));

        $this->post(route('admin.editor.destroy', $draft), ['confirm' => 1])->assertRedirect(route('admin.editor.index'));
        $this->assertNull(Article::find($draft->id));
        $this->assertSame(0, ArticleUser::where('article_id', $draft->id)->count());
    }

    public function test_liste_filtrable_et_apercu_article(): void
    {
        $admin = $this->user('admin');
        $draft = $this->article(['title' => 'Brouillon unique']);
        $this->article(['title' => 'Publié unique', 'status' => 'PUBLISHED', 'state' => 'VALID']);

        $this->actingAs($admin)->get(route('admin.editor.index', ['statut' => 'draft']))->assertOk()->assertSee('Brouillon unique')->assertDontSee('Publié unique');
        $this->get(route('admin.editor.index', ['statut' => 'published']))->assertSee('Publié unique')->assertDontSee('Brouillon unique');
        $this->get(route('admin.editor.preview', $draft))->assertOk()->assertSee('Aperçu réservé à la rédaction');
        $this->actingAs($this->user('author'))->get(route('admin.editor.preview', $draft))->assertForbidden();
    }

    // --- Numéros ---------------------------------------------------------------------------

    public function test_numero_en_double_refuse_et_numero_saisi_affiche(): void
    {
        $manager = $this->user('manager');
        $base = ['type' => 'periodical', 'volume_id' => $this->volume->id, 'published_label' => 'Décembre 2026'];

        // « N1 » existe déjà dans le volume : n° 1 refusé (création) ; hors volume ou autre numéro accepté.
        $this->actingAs($manager)->post(route('admin.issues-v2.store'), $base + ['title' => 'Doublon', 'number' => '1'])->assertSessionHasErrors('number');
        $this->assertNull(Issue::where('title', 'Doublon')->first());

        $this->post(route('admin.issues-v2.store'), $base + ['title' => 'Deuxième', 'number' => '2'])->assertSessionHasNoErrors();
        $second = Issue::where('title', 'Deuxième')->firstOrFail();
        $this->assertSame(2, \App\Support\IssueLabel::issueNumber($second));

        // Un brouillon sans numéro saisi ne décale pas le numéro saisi.
        Issue::create(['title' => 'Brouillon', 'publication_date' => '2026-01-01', 'volume_id' => $this->volume->id, 'status' => 'draft']);
        $this->assertSame(2, \App\Support\IssueLabel::issueNumber($second->fresh()));

        // Modification : passer au n° 1 refusé, conserver son propre numéro accepté.
        $this->post(route('admin.issues-v2.update', $second), $base + ['title' => 'Deuxième', 'number' => '1'])->assertSessionHasErrors('number');
        $this->post(route('admin.issues-v2.update', $second), $base + ['title' => 'Deuxième', 'number' => '2'])->assertSessionHasNoErrors();

        // Numéro existant sans numéro saisi : libellé inchangé après enregistrement sans toucher au champ.
        $before = \App\Support\IssueLabel::issueNumber($this->issue);
        $this->post(route('admin.issues-v2.update', $this->issue), $base + ['title' => 'N1'])->assertSessionHasNoErrors();
        $this->assertSame($before, \App\Support\IssueLabel::issueNumber($this->issue->fresh()));
        $this->assertNull($this->issue->fresh()->display_number);
    }

    public function test_creation_d_un_numero_avec_couverture_et_pdf_complet(): void
    {
        $manager = $this->user('manager');
        $html = $this->actingAs($manager)->get(route('admin.issues-v2.create'))->assertOk()->getContent();
        [$data, $action] = $this->formFields($html, '/admin/numeros');
        $data = array_replace($data, [
            'type' => 'proceedings', 'volume_id' => $this->volume->id, 'title' => 'Actes du colloque', 'number' => '4',
            'description' => 'Description', 'director' => 'Pr Directeur', 'published_label' => 'Décembre 2026',
        ]);
        $this->post($action, $data + [
            'cover' => UploadedFile::fake()->image('couv.jpg', 300, 400),
            'full_pdf' => UploadedFile::fake()->create('complet.pdf', 2048, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $issue = Issue::where('title', 'Actes du colloque')->firstOrFail();
        $this->assertSame('draft', $issue->status);
        $this->assertSame('proceedings', $issue->type);
        $this->assertSame('4', (string) $issue->number);
        $this->assertSame('Pr Directeur', $issue->director);
        $this->assertSame('Décembre 2026', $issue->published_label);
        $this->assertNotNull($issue->publication_date);
        Storage::disk('public')->assertExists($issue->cover_path);
        Storage::disk('public')->assertExists($issue->full_pdf_path);
        $this->assertSame(2048 * 1024, $issue->full_pdf_size);

        // Page publique : introuvable tant que brouillon ; aperçu pour la rédaction seulement.
        auth()->logout();
        $this->get(route('v2.issues.show', $issue->id))->assertNotFound();
        $this->actingAs($manager)->get(route('admin.issues-v2.preview', $issue))->assertOk()->assertSee('Aperçu réservé à la rédaction')->assertSee('Actes du colloque');
        $this->actingAs($this->user('author'))->get(route('admin.issues-v2.preview', $issue))->assertForbidden();
    }

    public function test_validation_numero_type_titre_unique_pdf_et_couverture(): void
    {
        $manager = $this->user('manager');
        $base = ['type' => 'special', 'volume_id' => $this->volume->id, 'title' => 'Titre', 'published_label' => 'Mars 2027'];

        $this->actingAs($manager)->post(route('admin.issues-v2.store'), array_replace($base, ['type' => 'inconnu']))->assertSessionHasErrors('type');
        $this->post(route('admin.issues-v2.store'), array_replace($base, ['title' => 'N1']))->assertSessionHasErrors('title');
        $this->post(route('admin.issues-v2.store'), array_diff_key($base, ['published_label' => 1]))->assertSessionHasErrors('publication_date');
        $this->post(route('admin.issues-v2.store'), $base + ['full_pdf' => UploadedFile::fake()->create('a.txt', 10, 'text/plain')])->assertSessionHasErrors('full_pdf');
        $this->post(route('admin.issues-v2.store'), $base + ['full_pdf' => UploadedFile::fake()->create('a.pdf', 70000, 'application/pdf')])->assertSessionHasErrors('full_pdf');
        $this->post(route('admin.issues-v2.store'), $base + ['cover' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertSessionHasErrors('cover');
        $this->assertSame(1, Issue::count());
    }

    public function test_modification_remplace_et_retire_les_fichiers(): void
    {
        $manager = $this->user('manager');
        $payload = ['type' => 'periodical', 'volume_id' => $this->volume->id, 'title' => 'N1', 'published_label' => 'Décembre 2026'];
        $this->actingAs($manager)->post(route('admin.issues-v2.update', $this->issue), $payload + ['full_pdf' => UploadedFile::fake()->create('a.pdf', 100, 'application/pdf')])->assertSessionHasNoErrors();
        $old = $this->issue->fresh()->full_pdf_path;
        $this->assertSame(100 * 1024, $this->issue->fresh()->full_pdf_size);

        $this->post(route('admin.issues-v2.update', $this->issue), $payload + ['full_pdf' => UploadedFile::fake()->create('b.pdf', 200, 'application/pdf')])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($old);
        $this->assertSame(200 * 1024, $this->issue->fresh()->full_pdf_size);

        $this->post(route('admin.issues-v2.update', $this->issue), $payload + ['remove_full_pdf' => 1])->assertSessionHasNoErrors();
        $this->assertNull($this->issue->fresh()->full_pdf_path);
        $this->assertNull($this->issue->fresh()->full_pdf_size);
    }

    public function test_sommaire_reordonnable_par_champ_et_par_fleches_et_rattachement(): void
    {
        $manager = $this->user('manager');
        $a = $this->article(['title' => 'Alpha', 'order_in_issue' => 1]);
        $b = $this->article(['title' => 'Bravo', 'order_in_issue' => 2]);
        $c = $this->article(['title' => 'Charlie', 'order_in_issue' => 3]);
        $payload = ['type' => 'periodical', 'volume_id' => $this->volume->id, 'title' => 'N1', 'published_label' => 'Décembre 2026'];

        $html = $this->actingAs($manager)->get(route('admin.issues-v2.edit', $this->issue))->assertOk()->getContent();
        $this->assertStringContainsString('name="order['.$a->id.']"', $html);
        [$data, $action] = $this->formFields($html, '/admin/numeros/'.$this->issue->id);

        $data['order'] = [$a->id => '3', $b->id => '1', $c->id => '2'];
        $this->post($action, $data)->assertSessionHasNoErrors();
        $order = fn () => Article::where('issue_id', $this->issue->id)->orderBy('order_in_issue')->pluck('title')->all();
        $this->assertSame(['Bravo', 'Charlie', 'Alpha'], $order());

        [$data, $action] = $this->formFields($this->get(route('admin.issues-v2.edit', $this->issue))->getContent(), '/admin/numeros/'.$this->issue->id);
        $this->post($action, $data + ['move' => $a->id.':up'])->assertSessionHasNoErrors();
        $this->assertSame(['Bravo', 'Alpha', 'Charlie'], $order());

        // Rattachement d'un article non publié d'un autre numéro ; un article publié ailleurs est refusé.
        $other = Issue::create(['title' => 'N2', 'publication_date' => '2026-12-02', 'volume_id' => $this->volume->id, 'description' => 'i', 'status' => 'draft']);
        $moved = $this->article(['title' => 'Delta', 'issue_id' => $other->id]);
        $pub = $this->article(['title' => 'Echo', 'issue_id' => $other->id, 'status' => 'PUBLISHED', 'state' => 'VALID']);
        $this->post($action, array_replace($data, ['attach_article_id' => $moved->id]))->assertSessionHasNoErrors();
        $this->assertSame($this->issue->id, $moved->fresh()->issue_id);
        $this->assertSame(4, $moved->fresh()->order_in_issue);
        $this->post($action, array_replace($data, ['attach_article_id' => $pub->id]))->assertSessionHasErrors('attach_article_id');
        $this->assertSame($other->id, $pub->fresh()->issue_id);
    }

    public function test_suppression_d_un_numero_refusee_si_articles_ou_publie(): void
    {
        $admin = $this->user('admin');
        $this->article();
        $this->actingAs($admin)->post(route('admin.issues-v2.destroy', $this->issue), ['confirm' => 1])->assertSessionHasErrors('issue');
        $this->assertNotNull(Issue::find($this->issue->id));

        $empty = Issue::create(['title' => 'Vide', 'publication_date' => '2026-12-03', 'volume_id' => $this->volume->id, 'description' => 'i', 'status' => 'draft']);
        $this->post(route('admin.issues-v2.destroy', $empty))->assertSessionHasErrors('confirm');
        $this->post(route('admin.issues-v2.destroy', $empty), ['confirm' => 1])->assertRedirect(route('admin.issues-v2.index'));
        $this->assertNull(Issue::find($empty->id));

        $pub = Issue::create(['title' => 'Publié vide', 'publication_date' => '2026-12-03', 'volume_id' => $this->volume->id, 'description' => 'i', 'status' => 'published']);
        $this->post(route('admin.issues-v2.destroy', $pub), ['confirm' => 1])->assertSessionHasErrors('issue');
        $this->assertNotNull(Issue::find($pub->id));
    }

    // --- Publication -----------------------------------------------------------------------

    public function test_publication_du_numero_transaction_doi_soumission_notification(): void
    {
        Mail::fake();
        config(['tinga.doi_prefix' => '10.5555/tinga']);
        $admin = $this->user('admin');
        $author = $this->user('author', ['firstname' => 'Kossi', 'lastname' => 'Auteur']);

        // Article lié à une soumission acceptée.
        $s = Submission::factory()->create([
            'user_id' => $author->id, 'stage' => 'accepted', 'matricule' => 'TINGA-2026-0001', 'discipline_id' => $this->discipline->id,
            'title' => 'Soumis', 'abstract' => 'R', 'coauthors' => [], 'stage_changed_at' => now(), 'submitted_at' => now(),
        ]);
        $ready = app(ArticleDrafter::class)->draft($s, $this->issue, $admin);
        $withDoi = $this->article(['title' => 'Avec DOI', 'doi' => '10.5555/manuel', 'order_in_issue' => 5]);
        $incomplete = $this->article(['title' => 'Incomplet', 'abstract' => null, 'order_in_issue' => 6]);
        $archived = $this->article(['title' => 'Archivé', 'status' => 'ARCHIVED']);
        $alreadyPub = $this->article(['title' => 'Déjà publié', 'status' => 'PUBLISHED', 'state' => 'VALID', 'publication_date' => '2020-05-05 10:00:00', 'order_in_issue' => 7]);

        // Rien d'autre ne doit bouger : un autre numéro publié avec son article.
        $oldIssue = Issue::create(['title' => 'Ancien', 'publication_date' => '2020-01-01', 'volume_id' => $this->volume->id, 'description' => 'i', 'status' => 'published']);
        $oldArticle = $this->article(['title' => 'Ancien article', 'issue_id' => $oldIssue->id, 'status' => 'PUBLISHED', 'state' => 'VALID', 'doi' => null]);
        $oldSnapshot = $oldArticle->fresh()->getAttributes();

        $this->actingAs($admin)->post(route('admin.issues-v2.publish', $this->issue))->assertSessionHasErrors('confirm');
        $this->assertSame('draft', $this->issue->fresh()->status);

        $this->post(route('admin.issues-v2.publish', $this->issue), ['confirm' => 1])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame('published', $this->issue->fresh()->status);
        $this->assertNotNull($this->issue->fresh()->doi);
        $ready->refresh();
        $this->assertSame('PUBLISHED', $ready->status);
        $this->assertSame('VALID', $ready->state);
        $this->assertNotNull($ready->publication_date);
        $this->assertNotNull($ready->doi);
        $this->assertStringStartsWith('10.5555/tinga.2026.v2.n1.', $ready->doi);
        $this->assertSame('10.5555/manuel', $withDoi->fresh()->doi); // jamais écrasé
        $this->assertSame('PUBLISHED', $withDoi->fresh()->status);
        $this->assertSame('DRAFT', $incomplete->fresh()->status);
        $this->assertSame('ARCHIVED', $archived->fresh()->status);
        $this->assertSame('2020-05-05 10:00:00', $alreadyPub->fresh()->publication_date->format('Y-m-d H:i:s'));
        $this->assertSame($oldSnapshot, $oldArticle->fresh()->getAttributes());
        $this->assertSame('published', $oldIssue->fresh()->status);

        // Soumission -> published + événement visible de l'auteur.
        $this->assertSame('published', $s->fresh()->stage);
        $event = SubmissionEvent::where('submission_id', $s->id)->where('type', 'stage_changed')->latest('id')->first();
        $this->assertNotNull($event);
        $this->assertContains($event->type, SubmissionEvent::AUTHOR_VISIBLE);
        $this->assertSame('published', $event->data['stage']);

        // Notification des auteurs (cloche + courriel), une seule fois.
        $this->assertSame(1, $author->notifications()->where('type', 'issue_published')->count());
        Mail::assertSent(\App\Mail\NotificationMail::class, fn ($m) => $m->hasTo($author->email));
        $this->assertSame(0, $this->user('author')->notifications()->count());

        // Second appel : refusé, rien ne change.
        $this->post(route('admin.issues-v2.publish', $this->issue), ['confirm' => 1])->assertSessionHasErrors('publish');
        $this->assertSame(1, $author->notifications()->where('type', 'issue_published')->count());

        // Page publique désormais visible, avec l'article publié.
        auth()->logout();
        $this->get(route('v2.issues.show', $this->issue->id))->assertOk()->assertSee('Soumis');
    }

    public function test_publication_sans_prefixe_doi_ne_genere_rien_et_refuse_un_numero_sans_article_pret(): void
    {
        $admin = $this->user('admin');
        $empty = Issue::create(['title' => 'Vide', 'publication_date' => '2026-12-03', 'volume_id' => $this->volume->id, 'description' => 'i', 'status' => 'draft']);
        $this->actingAs($admin)->post(route('admin.issues-v2.publish', $empty), ['confirm' => 1])->assertSessionHasErrors('publish');
        $this->assertSame('draft', $empty->fresh()->status);

        $a = $this->article();
        $this->post(route('admin.issues-v2.publish', $this->issue), ['confirm' => 1])->assertSessionHasNoErrors();
        $this->assertNull($this->issue->fresh()->doi);
        $this->assertNull($a->fresh()->doi);
        $this->assertSame('PUBLISHED', $a->fresh()->status);
    }

    public function test_depublication_remet_en_brouillon_sans_supprimer_de_donnees(): void
    {
        config(['tinga.doi_prefix' => '10.5555/tinga']);
        $admin = $this->user('admin');
        $a = $this->article();
        $this->actingAs($admin)->post(route('admin.issues-v2.publish', $this->issue), ['confirm' => 1]);
        $doi = $a->fresh()->doi;
        $this->assertNotNull($doi);

        $this->post(route('admin.issues-v2.unpublish', $this->issue))->assertSessionHasErrors('confirm');
        $this->assertSame('published', $this->issue->fresh()->status);

        $this->post(route('admin.issues-v2.unpublish', $this->issue), ['confirm' => 1])->assertSessionHasNoErrors();
        $this->assertSame('draft', $this->issue->fresh()->status);
        $this->assertNotNull(Article::find($a->id));
        $this->assertSame($doi, $a->fresh()->doi);
        $this->assertNotNull($a->fresh()->publication_date);
        $this->assertSame('DRAFT', $a->fresh()->status);
        $this->assertSame(1, $a->articleUsers()->count());
        auth()->logout();
        $this->get(route('v2.issues.show', $this->issue->id))->assertNotFound();

        // Republication possible.
        $this->actingAs($admin)->post(route('admin.issues-v2.publish', $this->issue), ['confirm' => 1])->assertSessionHasNoErrors();
        $this->assertSame('PUBLISHED', $a->fresh()->status);
        $this->assertSame($doi, $a->fresh()->doi);

        $this->post(route('admin.issues-v2.unpublish', Issue::create(['title' => 'Brouillon', 'publication_date' => '2026-12-09', 'volume_id' => $this->volume->id, 'description' => 'i', 'status' => 'draft'])), ['confirm' => 1])
            ->assertSessionHasErrors('publish');
    }

    public function test_depublication_refusee_si_un_article_publie_est_incomplet(): void
    {
        // Ancien article publié sans résumé : une dépublication le cacherait sans republication possible.
        $admin = $this->user('admin');
        $a = $this->article();
        $this->actingAs($admin)->post(route('admin.issues-v2.publish', $this->issue), ['confirm' => 1]);
        $this->assertSame('PUBLISHED', $a->fresh()->status);
        $a->forceFill(['abstract' => null])->save();

        $this->post(route('admin.issues-v2.unpublish', $this->issue), ['confirm' => 1])->assertSessionHasErrors();
        $this->assertSame('published', $this->issue->fresh()->status);
        $this->assertSame('PUBLISHED', $a->fresh()->status);
    }

    // --- Droits, flag, v1 -----------------------------------------------------------------

    public function test_droits_par_role(): void
    {
        $article = $this->article();
        $routes = [
            ['get', route('admin.editor.index')], ['get', route('admin.editor.create')], ['get', route('admin.editor.edit', $article)],
            ['get', route('admin.editor.preview', $article)], ['post', route('admin.editor.store')], ['post', route('admin.editor.update', $article)],
            ['post', route('admin.editor.destroy', $article)],
            ['get', route('admin.issues-v2.index')], ['get', route('admin.issues-v2.create')], ['get', route('admin.issues-v2.edit', $this->issue)],
            ['get', route('admin.issues-v2.preview', $this->issue)], ['post', route('admin.issues-v2.store')], ['post', route('admin.issues-v2.update', $this->issue)],
            ['post', route('admin.issues-v2.destroy', $this->issue)], ['post', route('admin.issues-v2.publish', $this->issue)], ['post', route('admin.issues-v2.unpublish', $this->issue)],
        ];

        foreach ($routes as [$method, $url]) {
            $this->get('/logout');
            $this->$method($url)->assertRedirect(route('login'));
        }
        foreach (['author', 'reviewer'] as $role) {
            $this->actingAs($this->user($role));
            foreach ($routes as [$method, $url]) {
                $this->$method($url)->assertForbidden();
            }
        }

        // Le gestionnaire accède à tout sauf à la publication.
        $this->actingAs($this->user('manager'));
        foreach (array_slice($routes, 0, 14) as [$method, $url]) {
            if ($method === 'get') {
                $this->get($url)->assertOk();
            }
        }
        $this->post(route('admin.issues-v2.publish', $this->issue), ['confirm' => 1])->assertForbidden();
        $this->post(route('admin.issues-v2.unpublish', $this->issue), ['confirm' => 1])->assertForbidden();
        $this->assertSame('draft', $this->issue->fresh()->status);
        $this->assertSame('DRAFT', $article->fresh()->status);

        $this->actingAs($this->user('admin'))->get(route('admin.issues-v2.edit', $this->issue))->assertOk()->assertSee('Publier le numéro');
        $this->actingAs($this->user('manager'))->get(route('admin.issues-v2.edit', $this->issue))->assertDontSee('Je confirme la publication');
    }

    public function test_csrf_sur_toutes_les_actions_et_tous_les_formulaires(): void
    {
        // Les tests désactivent la vérification : on contrôle donc le groupe `web` (VerifyCsrfToken) et le jeton dans chaque formulaire.
        foreach (app('router')->getRoutes() as $route) {
            if (! str_starts_with((string) $route->getName(), 'admin.editor.') && ! str_starts_with((string) $route->getName(), 'admin.issues-v2.')) {
                continue;
            }
            $this->assertContains('web', $route->gatherMiddleware(), $route->getName());
            if (in_array('POST', $route->methods(), true)) {
                $this->assertNotContains('GET', $route->methods(), $route->getName());
            }
        }

        $admin = $this->user('admin');
        $article = $this->article();
        $this->issue->update(['status' => 'published']);
        $pages = [route('admin.editor.create'), route('admin.editor.edit', $article), route('admin.issues-v2.create'), route('admin.issues-v2.edit', $this->issue)];
        foreach ($pages as $url) {
            $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();
            preg_match_all('/<form\b[^>]*method="POST"[^>]*>(.*?)<\/form>/is', $html, $m);
            $this->assertNotEmpty($m[1]);
            foreach ($m[1] as $body) {
                $this->assertStringContainsString('name="_token"', $body, $url);
            }
        }
    }

    public function test_les_routes_repondent_404_quand_le_flag_est_coupe(): void
    {
        config(['tinga.design_v2' => false]);
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/admin/editeur')->assertNotFound();
        $this->get('/admin/numeros/nouveau')->assertNotFound();
        $this->post('/admin/numeros/'.$this->issue->id.'/publier', ['confirm' => 1])->assertNotFound();
        $this->assertSame('draft', $this->issue->fresh()->status);
    }

    public function test_v1_inchangee(): void
    {
        $admin = $this->user('admin');
        $article = $this->article(['status' => 'SUBMITTED', 'state' => 'VALID']);
        $this->actingAs($admin)->get(route('admin.articles.list', 'DRAFT'))->assertOk();
        $this->get(route('admin.volumes.list'))->assertOk();
        $this->get(route('admin.issues.list', $this->volume->id))->assertOk();
        // La publication v1 d'un article reste inchangée (POST publish, issue #39).
        $this->post(route('admin.articles.publish', $article->id));
        $this->assertSame('PUBLISHED', $article->fresh()->status);
        // Les numéros existants sont « published » par défaut (colonne par défaut du lot 0).
        $legacy = Issue::create(['title' => 'Legacy', 'publication_date' => '2020-01-01', 'volume_id' => $this->volume->id, 'description' => 'i']);
        $this->assertSame('published', $legacy->fresh()->status);
    }

    public function test_les_entrees_de_menu_pointent_vers_l_editeur(): void
    {
        $this->actingAs($this->user('manager'))->get('/espace')->assertOk()
            ->assertSee(route('admin.editor.index'), false)->assertSee(route('admin.issues-v2.create'), false);
    }
}
