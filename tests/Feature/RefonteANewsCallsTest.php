<?php

namespace Tests\Feature;

use App\Models\Call;
use App\Models\News;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Refonte A (#47) : actualités, appels à contributions, flux RSS. */
class RefonteANewsCallsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['tinga.design_v2' => true]);
    }

    private function user(string $role): User
    {
        $u = User::create([
            'firstname' => 'Ama', 'lastname' => ucfirst($role), 'username' => $role.'-a',
            'email' => $role.'@a.test', 'password' => Hash::make('mot-de-passe-de-test-a'),
        ]);
        $u->assignRole($role);

        return $u;
    }

    private function newsData(array $o = []): array
    {
        return array_merge(['title' => 'Titre test', 'category' => 'release', 'body' => 'Corps', 'status' => 'draft'], $o);
    }

    private function callData(array $o = []): array
    {
        return array_merge(['title' => 'Appel test', 'body' => 'Texte', 'status' => 'draft'], $o);
    }

    public function test_seules_les_actualites_publiees_sont_visibles(): void
    {
        $pub = News::factory()->create(['title' => 'Publiée A']);
        $draft = News::factory()->create(['title' => 'Brouillon B', 'status' => News::STATUS_DRAFT]);
        $future = News::factory()->create(['title' => 'Future C', 'published_at' => now()->addDay()]);

        $this->get(route('v2.news.index'))->assertOk()->assertSee('Publiée A')
            ->assertDontSee('Brouillon B')->assertDontSee('Future C');
        $this->get(route('v2.news.show', $pub->slug))->assertOk()->assertSee('Publiée A');
        $this->get(route('v2.news.show', $draft->slug))->assertNotFound();
        $this->get(route('v2.news.show', $future->slug))->assertNotFound();
    }

    public function test_filtre_par_categorie_et_pagination(): void
    {
        News::factory()->create(['title' => 'Une parution', 'category' => 'release']);
        News::factory()->create(['title' => 'Un appel', 'category' => 'call']);
        $this->get(route('v2.news.index', ['categorie' => 'release']))->assertSee('Une parution')->assertDontSee('Un appel');
        $this->get(route('v2.news.index', ['categorie' => 'bidon']))->assertSee('Une parution')->assertSee('Un appel');

        News::factory()->count(12)->create(['category' => 'event']);
        $this->get(route('v2.news.index', ['categorie' => 'event']))->assertSee('page=2', false);
    }

    public function test_detail_lie_appel_et_numero(): void
    {
        $call = Call::factory()->create(['title' => 'Appel lié']);
        $n = News::factory()->create(['call_id' => $call->id]);
        $this->get(route('v2.news.show', $n->slug))->assertSee(route('v2.calls.show', $call->slug), false);
    }

    public function test_404_quand_design_v2_coupe(): void
    {
        $n = News::factory()->create();
        config(['tinga.design_v2' => false]);
        $this->get(route('v2.news.index'))->assertNotFound();
        $this->get(route('v2.news.show', $n->slug))->assertNotFound();
        $this->get(route('v2.news.rss'))->assertNotFound();
        $this->get(route('v2.calls.index'))->assertNotFound();
        $this->actingAs($this->user('admin'))->get(route('admin.news.index'))->assertNotFound();
    }

    public function test_rss_valide_et_seulement_publies(): void
    {
        News::factory()->create(['title' => 'Dans le flux & plus']);
        News::factory()->create(['title' => 'Hors flux', 'status' => News::STATUS_DRAFT]);
        $res = $this->get(route('v2.news.rss'))->assertOk();
        $this->assertStringContainsString('application/rss+xml', $res->headers->get('Content-Type'));
        $xml = simplexml_load_string($res->getContent());
        $this->assertNotFalse($xml);
        $this->assertSame('2.0', (string) $xml['version']);
        $this->assertCount(1, $xml->channel->item);
        $this->assertSame('Dans le flux & plus', (string) $xml->channel->item[0]->title);
        $this->assertNotEmpty((string) $xml->channel->item[0]->pubDate);
    }

    public function test_appels_visibles_publies_ou_clos_seulement(): void
    {
        $open = Call::factory()->create(['title' => 'Appel ouvert']);
        $closed = Call::factory()->create(['title' => 'Appel clos', 'status' => Call::STATUS_CLOSED]);
        $draft = Call::factory()->create(['title' => 'Appel brouillon', 'status' => Call::STATUS_DRAFT]);

        $this->get(route('v2.calls.index'))->assertOk()->assertSee('Appel ouvert')->assertSee('Appel clos')->assertDontSee('Appel brouillon');
        $this->get(route('v2.calls.show', $open->slug))->assertOk()->assertSee('Soumettre pour cet appel');
        $this->get(route('v2.calls.show', $closed->slug))->assertOk()->assertDontSee('Soumettre pour cet appel');
        $this->get(route('v2.calls.show', $draft->slug))->assertNotFound();
    }

    public function test_bouton_soumettre_retombe_sur_login_sans_route(): void
    {
        $call = Call::factory()->create();
        $this->get(route('v2.calls.show', $call->slug))->assertSee(route('login'), false);
    }

    public function test_encadre_accueil_choisit_la_date_limite_la_plus_proche(): void
    {
        Call::factory()->create(['title' => 'Loin', 'deadline' => now()->addDays(60)->toDateString()]);
        Call::factory()->create(['title' => 'Proche', 'deadline' => now()->addDays(5)->toDateString()]);
        Call::factory()->create(['title' => 'Passé', 'deadline' => now()->subDays(5)->toDateString()]);
        $html = view('v2.partials.home.call')->render();
        $this->assertStringContainsString('Proche', $html);
        $this->assertStringNotContainsString('Loin', $html);
        $this->assertStringNotContainsString('Passé', $html);
    }

    public function test_droits_admin(): void
    {
        $this->get(route('admin.news.index'))->assertRedirect(route('login'));
        $this->get(route('admin.calls.index'))->assertRedirect(route('login'));
        foreach (['author', 'reviewer'] as $role) {
            $this->actingAs($this->user($role))->get(route('admin.news.index'))->assertForbidden();
            $this->post(route('admin.news.store'), $this->newsData())->assertForbidden();
            $this->get(route('admin.calls.create'))->assertForbidden();
            auth()->logout();
        }
        foreach (['admin', 'manager'] as $role) {
            $this->actingAs($this->user($role));
            $this->get(route('admin.news.index'))->assertOk();
            $this->get(route('admin.calls.index'))->assertOk();
            $this->get(route('admin.news.create'))->assertOk();
            $this->get(route('admin.calls.create'))->assertOk();
            auth()->logout();
            User::where('email', $role.'@a.test')->delete();
        }
    }

    public function test_ecritures_en_post_avec_csrf(): void
    {
        $this->assertContains(\App\Http\Middleware\VerifyCsrfToken::class, app('router')->getMiddlewareGroups()['web']);
        foreach (['admin.news.store', 'admin.news.update', 'admin.news.toggle', 'admin.news.destroy',
            'admin.calls.store', 'admin.calls.update', 'admin.calls.toggle', 'admin.calls.destroy'] as $name) {
            $route = app('router')->getRoutes()->getByName($name);
            $this->assertNotContains('GET', $route->methods(), $name);
            $this->assertContains('web', $route->gatherMiddleware(), $name);
        }
    }

    public function test_cycle_actualite_admin(): void
    {
        Storage::fake('public');
        $admin = $this->user('admin');
        $this->actingAs($admin)->post(route('admin.news.store'), $this->newsData([
            'title' => 'Ma nouvelle', 'image' => UploadedFile::fake()->image('a.jpg'),
        ]))->assertRedirect();
        $n = News::firstWhere('title', 'Ma nouvelle');
        $this->assertSame('ma-nouvelle', $n->slug);
        $this->assertSame($admin->id, $n->user_id);
        Storage::disk('public')->assertExists($n->image_path);
        $this->get(route('v2.news.show', $n->slug))->assertNotFound();

        $this->post(route('admin.news.toggle', $n))->assertRedirect();
        $this->assertSame('published', $n->fresh()->status);
        $this->assertNotNull($n->fresh()->published_at);
        $this->get(route('v2.news.show', $n->slug))->assertOk();

        $this->put(route('admin.news.update', $n), $this->newsData(['title' => 'Renommée', 'status' => 'published']))->assertRedirect();
        $this->assertSame('ma-nouvelle', $n->fresh()->slug);

        $path = $n->fresh()->image_path;
        $this->delete(route('admin.news.destroy', $n))->assertRedirect(route('admin.news.index'));
        $this->assertNull(News::find($n->id));
        Storage::disk('public')->assertMissing($path);
    }

    public function test_slugs_uniques(): void
    {
        $this->actingAs($this->user('manager'));
        $this->post(route('admin.news.store'), $this->newsData());
        $this->post(route('admin.news.store'), $this->newsData());
        $this->assertEqualsCanonicalizing(['titre-test', 'titre-test-2'], News::pluck('slug')->all());
    }

    public function test_validation_fichiers_actualite(): void
    {
        Storage::fake('public');
        $this->actingAs($this->user('admin'));
        $this->post(route('admin.news.store'), $this->newsData(['image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('image');
        $this->post(route('admin.news.store'), $this->newsData(['image' => UploadedFile::fake()->create('x.svg', 10, 'image/svg+xml')]))->assertSessionHasErrors('image');
        $this->post(route('admin.news.store'), $this->newsData(['image' => UploadedFile::fake()->image('big.jpg')->size(5000)]))->assertSessionHasErrors('image');
        $this->assertSame(0, News::count());
    }

    public function test_cycle_appel_et_validation_pdf(): void
    {
        Storage::fake('public');
        $this->actingAs($this->user('admin'));
        $this->post(route('admin.calls.store'), $this->callData(['pdf' => UploadedFile::fake()->image('a.png')]))->assertSessionHasErrors('pdf');
        $this->post(route('admin.calls.store'), $this->callData(['pdf' => UploadedFile::fake()->create('a.pdf', 20000, 'application/pdf')]))->assertSessionHasErrors('pdf');
        $this->post(route('admin.calls.store'), $this->callData(['pdf' => UploadedFile::fake()->create('a.pdf', 100, 'application/pdf')]))->assertRedirect();
        $c = Call::first();
        Storage::disk('public')->assertExists($c->pdf_path);
        $this->post(route('admin.calls.toggle', $c));
        $this->assertSame('published', $c->fresh()->status);
        $this->get(route('v2.calls.show', $c->slug))->assertOk()->assertSee(Storage::disk('public')->url($c->pdf_path), false);
        $path = $c->pdf_path;
        $this->delete(route('admin.calls.destroy', $c));
        $this->assertSame(0, Call::count());
        Storage::disk('public')->assertMissing($path);
    }

    public function test_markdown_sans_html_injecte(): void
    {
        $n = News::factory()->create(['body' => "**gras** <script>alert(1)</script><img src=x onerror=alert(2)>\n\n[mal](javascript:alert(3))"]);
        $res = $this->get(route('v2.news.show', $n->slug))->assertOk();
        $res->assertSee('<strong>gras</strong>', false);
        $res->assertDontSee('<script>alert(1)', false);
        $res->assertDontSee('onerror', false);
        $res->assertDontSee('javascript:alert(3)', false);
    }
}
