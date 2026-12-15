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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Issue #19 : parcours de recette automatisés, dans les deux designs.
 * Connexion admin (réussie, refusée, non-admin), déconnexion, téléchargement réel d'un PDF.
 */
class RecetteParcoursTest extends TestCase
{
    use RefreshDatabase;

    private const MDP = 'mot-de-passe-de-test-recette';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public static function designs(): array
    {
        return ['v1' => [false], 'v2' => [true]];
    }

    private function user(string $role, string $email): User
    {
        $user = User::create([
            'firstname' => 'Kɔfi', 'lastname' => 'ŊƆMBƐ', 'username' => $email,
            'email' => $email, 'password' => Hash::make(self::MDP),
        ]);
        $user->assignRole($role);

        return $user;
    }

    /** @dataProvider designs */
    public function test_connexion_admin_puis_deconnexion(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);
        Journal::create(['title' => 'Tɩ́ɩ́ŋá', 'description' => 'Revue', 'issn' => '3078-3992', 'logo_path' => 'logo.png']);
        $admin = $this->user('admin', 'admin@recette.test');

        $this->postJson('/login', ['email' => $admin->email, 'password' => self::MDP])
            ->assertOk()->assertJson(['ok' => true]);
        $this->assertAuthenticatedAs($admin);

        $this->get(route('admin.articles.list'))->assertOk();
        $this->get(route('admin.volumes.list'))->assertOk();

        $this->get(route('logout'));
        $this->assertGuest();
        $this->get(route('admin.articles.list'))->assertRedirect();
    }

    /** @dataProvider designs */
    public function test_connexion_refusee_mauvais_mot_de_passe(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);
        $admin = $this->user('admin', 'admin@recette.test');

        $this->postJson('/login', ['email' => $admin->email, 'password' => 'faux'])
            ->assertOk()->assertJson(['ok' => false]);
        $this->assertGuest();
    }

    /** @dataProvider designs */
    public function test_connexion_refusee_pour_un_auteur(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);
        $auteur = $this->user('author', 'auteur@recette.test');

        $this->postJson('/login', ['email' => $auteur->email, 'password' => self::MDP])
            ->assertOk()->assertJson(['ok' => false]);
        $this->assertGuest();
    }

    /** @dataProvider designs */
    public function test_telechargement_reel_d_un_pdf(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);
        Storage::fake('local');

        $journal = Journal::create(['title' => 'Tɩ́ɩ́ŋá', 'description' => 'Revue', 'issn' => '3078-3992', 'logo_path' => 'logo.png']);
        $volume = Volume::create(['title' => 'Volume 1', 'description' => 'v', 'year' => '2024', 'journal_id' => $journal->id]);
        $issue = Issue::create(['publication_date' => '2024-06-30', 'volume_id' => $volume->id]);
        $discipline = Discipline::create(['name' => 'Linguistique', 'description' => 'd', 'journal_id' => $journal->id]);
        $auteur = $this->user('author', 'auteur@recette.test');
        $article = Article::create([
            'title' => 'Les tons du kabɩyɛ', 'status' => 'PUBLISHED', 'state' => 'VALID',
            'issue_id' => $issue->id, 'discipline_id' => $discipline->id, 'user_id' => $auteur->id,
        ]);

        // Même convention que la prod : url = chemin sur le disque local, path = chemin public.
        $nom = 'recette-test-'.uniqid().'.pdf';
        Storage::put('public/files/articles/'.$nom, '%PDF-1.4 recette');
        $public = public_path($nom);
        file_put_contents($public, '%PDF-1.4 recette');

        try {
            $file = File::create([
                'mime_type' => 'application/pdf', 'path' => $nom, 'url' => 'public/files/articles/'.$nom,
                'name' => $nom, 'description' => 'Article complet', 'article_id' => $article->id,
            ]);

            $response = $this->get(route('web.files.download', $file->id));
            $response->assertOk();
            $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
            $this->assertStringContainsString($nom, $response->headers->get('content-disposition'));
        } finally {
            @unlink($public);
        }
    }

    /** @dataProvider designs */
    public function test_fichier_absent_ne_plante_pas(bool $v2): void
    {
        config(['tinga.design_v2' => $v2]);
        Storage::fake('local');

        $journal = Journal::create(['title' => 'T', 'description' => 'R', 'issn' => '1', 'logo_path' => 'l.png']);
        $volume = Volume::create(['title' => 'V', 'description' => 'v', 'year' => '2024', 'journal_id' => $journal->id]);
        $issue = Issue::create(['publication_date' => '2024-06-30', 'volume_id' => $volume->id]);
        $auteur = $this->user('author', 'auteur@recette.test');
        $article = Article::create(['title' => 'A', 'issue_id' => $issue->id, 'user_id' => $auteur->id]);
        $file = File::create([
            'mime_type' => 'application/pdf', 'path' => 'absent.pdf', 'url' => 'public/files/articles/absent.pdf',
            'name' => 'absent.pdf', 'description' => 'x', 'article_id' => $article->id,
        ]);

        $this->get(route('web.files.download', $file->id))->assertRedirect();
    }
}
