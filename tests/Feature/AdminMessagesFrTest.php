<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Discipline;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Volume;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** #38 : messages de l'administration en français correct (libellés de champs, accords, rôles). */
class AdminMessagesFrTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Journal $journal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->journal = Journal::create(['title' => 'Tɩ́ɩ́ŋá', 'description' => 'Revue', 'issn' => '3078-3992', 'logo_path' => 'assets/images/logo.png']);
        $this->admin = User::create(['firstname' => 'Ama', 'lastname' => 'Admin', 'email' => 'admin@example.test', 'password' => Str::random(14).'a7']);
        $this->admin->assignRole('admin');
    }

    public function test_erreur_de_validation_avec_libelles_francais(): void
    {
        $res = $this->actingAs($this->admin)->postJson(route('admin.users.store'), ['role' => 'author', 'lastname' => 'Mensah']);
        $msg = $res->json('message');
        $this->assertStringContainsString('prénoms', $msg);
        $this->assertStringNotContainsString('firstname', $msg);
        $this->assertStringNotContainsString('more error', $msg);

        $res = $this->actingAs($this->admin)->postJson(route('admin.articles.store.author.sync'), []);
        $this->assertStringContainsString('auteur', $res->json('message'));
        $this->assertStringNotContainsString('user id', $res->json('message'));
    }

    public function test_libelles_des_champs_resume_date_et_fichier(): void
    {
        $v = validator(['title' => 'x', 'discipline' => '', 'files' => ['a']], [
            'abstract' => 'required', 'publication_date' => 'required', 'files.*' => 'mimes:pdf',
        ]);
        $errors = $v->errors()->all();
        $this->assertContains('Le champ résumé est obligatoire.', $errors);
        $this->assertContains('Le champ date de publication est obligatoire.', $errors);
        $this->assertStringContainsString('fichier PDF', implode(' ', $errors));
        $this->assertStringNotContainsString('files.0', implode(' ', $errors));
    }

    public function test_connexion_refusee_en_francais(): void
    {
        $this->postJson('/login', ['email' => 'nobody@example.test', 'password' => 'abc'])
            ->assertJsonFragment(['message' => 'Adresse e-mail ou mot de passe invalide.']);
    }

    public function test_messages_d_ajout_et_de_modification_accordes(): void
    {
        $this->actingAs($this->admin);
        $r = $this->postJson(route('admin.disciplines.store'), ['name' => 'Linguistique', 'journal_id' => $this->journal->id]);
        $this->assertStringContainsString('a été ajoutée avec succès', $r->json('message'));

        $d = Discipline::first();
        $this->deleteJson(route('admin.disciplines.delete', $d->id))
            ->assertJsonFragment(['message' => 'La discipline a été supprimée avec succès.']);

        $r = $this->postJson(route('admin.volumes.store'), ['title' => 'Vol 1', 'year' => 2024, 'journal_id' => $this->journal->id]);
        $this->assertStringContainsString('a été ajouté avec succès', $r->json('message'));
    }

    public function test_roles_affiches_en_francais_valeurs_inchangees(): void
    {
        config(['tinga.design_v2' => true]);
        $html = $this->actingAs($this->admin)->get('/admin/users/list')->assertOk()->getContent();
        $this->assertStringContainsString('Évaluateur', $html);
        $this->assertStringContainsString('value="reviewer"', $html);
        $this->assertStringNotContainsString('>reviewer<', preg_replace('/\s+/', '', $html));
    }
}
