<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Discipline;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\User;
use App\Models\Volume;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Issue #18 : seeders refusés en production, commandes de contrôle en lecture seule.
 */
class ProtectionDonneesTest extends TestCase
{
    use RefreshDatabase;

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/tinga_test_'.uniqid();
        mkdir($this->tmp.'/public/sub', 0777, true);
        config(['filesystems.disks.public.root' => $this->tmp.'/public']);
        config(['filesystems.disks.local.root' => $this->tmp.'/local']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    private function seederClasses(): array
    {
        return collect(glob(database_path('seeders/*Seeder.php')))
            ->map(fn ($f) => 'Database\\Seeders\\'.basename($f, '.php'))
            ->all();
    }

    public function test_tous_les_seeders_refusent_la_production(): void
    {
        $classes = $this->seederClasses();
        $this->assertGreaterThanOrEqual(14, count($classes));

        // Les rôles/permissions de la refonte sont créés par migration : on compare à l'état initial.
        $tables = ['users', 'roles', 'permissions', 'journals', 'volumes', 'issues', 'articles', 'disciplines'];
        $avant = collect($tables)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();

        $this->app['env'] = 'production';

        foreach ($classes as $class) {
            try {
                (new $class)->run();
                $this->fail("$class n'a pas refusé la production");
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('interdits en production', $e->getMessage());
            }
        }

        foreach ($tables as $table) {
            $this->assertSame($avant[$table], DB::table($table)->count(), "$table a été écrit");
        }
    }

    public function test_db_seed_class_refuse_la_production(): void
    {
        $avant = DB::table('roles')->count(); // rôles créés par migration (refonte)
        $this->app['env'] = 'production';
        try {
            $this->artisan('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);
            $this->fail('db:seed --class aurait dû lever une exception');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('interdits en production', $e->getMessage());
        }
        $this->assertSame($avant, DB::table('roles')->count());
    }

    public function test_seeder_dev_fonctionne_hors_production_avec_mot_de_passe_env(): void
    {
        putenv('SEED_ADMIN_PASSWORD=mdp-de-test-123');
        $_ENV['SEED_ADMIN_PASSWORD'] = 'mdp-de-test-123';
        // Un .env local copié de .env.example définit SEED_ADMIN_PASSWORD vide dans $_SERVER,
        // que env() lit en premier : on le remplace aussi.
        $avant = $_SERVER['SEED_ADMIN_PASSWORD'] ?? null;
        $_SERVER['SEED_ADMIN_PASSWORD'] = 'mdp-de-test-123';
        try {
            $this->seed(\Database\Seeders\DatabaseDevSeeder::class);
        } finally {
            putenv('SEED_ADMIN_PASSWORD');
            unset($_ENV['SEED_ADMIN_PASSWORD']);
            if ($avant === null) {
                unset($_SERVER['SEED_ADMIN_PASSWORD']);
            } else {
                $_SERVER['SEED_ADMIN_PASSWORD'] = $avant;
            }
        }
        $admin = User::where('email', 'admin@revue-tinga.com')->firstOrFail();
        $this->assertTrue(Hash::check('mdp-de-test-123', $admin->password));
    }

    public function test_inventaire_compte_et_ecrit_le_json(): void
    {
        User::factory()->count(2)->create();
        file_put_contents($this->tmp.'/public/a.pdf', 'x');
        file_put_contents($this->tmp.'/public/sub/b.pdf', 'y');
        $path = $this->tmp.'/inv.json';

        $this->artisan('tinga:inventaire', ['--save' => $path])->assertSuccessful();

        $data = json_decode(file_get_contents($path), true);
        $this->assertSame(2, $data['users']);
        $this->assertSame(0, $data['articles']);
        $this->assertSame(2, $data['fichiers_storage_public']);
    }

    public function test_inventaire_compare_detecte_une_baisse(): void
    {
        User::factory()->count(2)->create();
        $path = $this->tmp.'/inv.json';
        $this->artisan('tinga:inventaire', ['--save' => $path])->assertSuccessful();

        // Identique ou en hausse : succès
        User::factory()->create();
        $this->artisan('tinga:inventaire', ['--compare' => $path])->assertSuccessful();

        // Baisse d'utilisateurs : échec
        User::query()->delete();
        $this->artisan('tinga:inventaire', ['--compare' => $path])->assertFailed();

        // Baisse de fichiers : échec
        User::factory()->count(2)->create();
        file_put_contents($this->tmp.'/public/a.pdf', 'x');
        $this->artisan('tinga:inventaire', ['--save' => $path])->assertSuccessful();
        unlink($this->tmp.'/public/a.pdf');
        $this->artisan('tinga:inventaire', ['--compare' => $path])->assertFailed();
    }

    public function test_inventaire_compte_tables_refonte_et_manuscrits(): void
    {
        mkdir($this->tmp.'/local/submissions/1', 0777, true);
        file_put_contents($this->tmp.'/local/submissions/1/m.docx', 'x');
        $path = $this->tmp.'/inv.json';

        $this->artisan('tinga:inventaire', ['--save' => $path])->assertSuccessful();

        $data = json_decode(file_get_contents($path), true);
        $this->assertSame(0, $data['submissions']);
        $this->assertSame(0, $data['review_assignments']);
        $this->assertSame(1, $data['fichiers_soumissions']);

        // Manuscrit perdu : baisse détectée
        unlink($this->tmp.'/local/submissions/1/m.docx');
        $this->artisan('tinga:inventaire', ['--compare' => $path])->assertFailed();
    }

    public function test_inventaire_compare_accepte_les_tables_nouvelles(): void
    {
        // Inventaire de référence pris avant la refonte : sans ses tables.
        $path = $this->tmp.'/inv.json';
        file_put_contents($path, json_encode(['users' => 0, 'articles' => 0]));

        $this->artisan('tinga:inventaire', ['--compare' => $path])
            ->expectsOutputToContain('NOUVEAU')
            ->assertSuccessful();
    }

    public function test_inventaire_ne_modifie_pas_la_base(): void
    {
        User::factory()->count(2)->create();
        $this->artisan('tinga:inventaire')->assertSuccessful();
        $this->assertSame(2, User::count());
    }

    public function test_mots_de_passe_par_defaut_liste_id_et_roles_sans_hash(): void
    {
        Role::create(['name' => 'admin']);
        $faible = User::factory()->create(['password' => Hash::make('secret')]);
        $faible->assignRole('admin');
        $fort = User::factory()->create(['password' => Hash::make('un-mot-de-passe-solide')]);

        $this->artisan('tinga:mots-de-passe-par-defaut')
            ->expectsOutputToContain('admin')
            ->doesntExpectOutputToContain($faible->fresh()->password)
            ->assertFailed();

        $fort->delete();
        $faible->delete();
        $this->artisan('tinga:mots-de-passe-par-defaut')->assertSuccessful();
    }

    public function test_creation_auteur_sans_mot_de_passe_genere_un_mot_de_passe_aleatoire(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $journal = Journal::create(['title' => 'T', 'description' => 'R', 'issn' => '1', 'logo_path' => 'l']);
        $volume = Volume::create(['title' => 'V', 'description' => 'v', 'year' => '2024', 'journal_id' => $journal->id]);
        $issue = Issue::create(['title' => 'N', 'description' => 'n', 'publication_date' => '2024-06-30', 'volume_id' => $volume->id]);
        $discipline = Discipline::create(['name' => 'L', 'description' => 'd', 'journal_id' => $journal->id]);
        $article = Article::create([
            'title' => 'A', 'abstract' => 'r', 'en_abstract' => 'a', 'keywords' => 'k', 'doi' => '10.1/x', 'matricule' => 'M1',
            'status' => 'DRAFT', 'state' => 'INVALID', 'publication_date' => '2024-06-30 10:00:00',
            'issue_id' => $issue->id, 'discipline_id' => $discipline->id, 'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)->postJson('/admin/articles/store/author/create-and-sync', [
            'lastname' => 'Nouveau', 'firstname' => 'Auteur', 'email' => 'nouveau@example.test', 'article_id' => $article->id,
        ])->assertOk()->assertJson(['ok' => true]);

        $auteur = User::where('email', 'nouveau@example.test')->firstOrFail();
        $this->assertFalse(Hash::check('secret', $auteur->password));
        $this->assertFalse(Hash::check('', $auteur->password));
        $this->artisan('tinga:mots-de-passe-par-defaut')->assertSuccessful();
    }
}
