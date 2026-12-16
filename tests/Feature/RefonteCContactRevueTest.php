<?php

namespace Tests\Feature;

use App\Mail\ContactMessageReceived;
use App\Models\Call;
use App\Models\Committee;
use App\Models\CommitteeMember;
use App\Models\ContactMessage;
use App\Models\Document;
use App\Models\JournalSetting;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Refonte C (#49) : contact, la revue, instructions, soumettre, pages légales, administration associée. */
class RefonteCContactRevueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['tinga.design_v2' => true]);
        RateLimiter::clear('contact-form:'.ContactMessage::hashIp('127.0.0.1'));
    }

    private function user(string $role): User
    {
        $u = User::create([
            'firstname' => 'Ama', 'lastname' => 'Test', 'username' => $role.'c',
            'email' => $role.'@c.test', 'password' => Hash::make('mot-de-passe-de-test-c'),
        ]);
        $u->assignRole($role);

        return $u;
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'name' => 'Visiteur', 'email' => 'visiteur@example.test', 'subject' => 'Bonjour',
            'message' => 'Un message de test.', 'consent' => '1', 'website' => '',
        ], $over);
    }

    // --- Contact --------------------------------------------------------------------------

    public function test_contact_enregistre_hache_l_ip_et_envoie_un_courriel(): void
    {
        Mail::fake();
        $this->post(route('v2.contact.send'), $this->payload())
            ->assertRedirect(route('v2.contact.show'))->assertSessionHas('success');

        $m = ContactMessage::firstOrFail();
        $this->assertSame('Bonjour', $m->subject);
        $this->assertSame(ContactMessage::hashIp('127.0.0.1'), $m->ip_hash);
        $this->assertStringNotContainsString('127.0.0.1', (string) $m->ip_hash);
        $this->assertSame(64, strlen($m->ip_hash));
        Mail::assertSent(ContactMessageReceived::class, fn ($mail) => $mail->hasTo(tinga_setting('journal.email')));
    }

    public function test_contact_champs_manquants_et_consentement_obligatoires(): void
    {
        foreach (['name', 'email', 'subject', 'message', 'consent'] as $field) {
            $this->post(route('v2.contact.send'), $this->payload([$field => '']))->assertSessionHasErrors($field);
        }
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_contact_champ_piege_n_enregistre_rien(): void
    {
        Mail::fake();
        $this->post(route('v2.contact.send'), $this->payload(['website' => 'http://spam.test']))->assertRedirect();
        $this->assertSame(0, ContactMessage::count());
        Mail::assertNothingSent();
    }

    public function test_contact_limitation_de_debit(): void
    {
        Mail::fake();
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('v2.contact.send'), $this->payload())->assertSessionHas('success');
        }
        $this->post(route('v2.contact.send'), $this->payload())->assertSessionHasErrors('rate');
        $this->assertSame(5, ContactMessage::count());
    }

    public function test_un_echec_d_envoi_n_empeche_pas_l_enregistrement(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP indisponible'));
        $this->post(route('v2.contact.send'), $this->payload())->assertRedirect()->assertSessionHas('success');
        $this->assertSame(1, ContactMessage::count());
    }

    // --- Pages publiques ------------------------------------------------------------------

    public static function publicRoutes(): array
    {
        return [['v2.contact.show'], ['v2.about'], ['v2.instructions'], ['v2.submit-info'], ['v2.legal.terms'], ['v2.legal.privacy']];
    }

    /** @dataProvider publicRoutes */
    public function test_pages_publiques_200_flag_actif_et_404_flag_coupe(string $route): void
    {
        $this->get(route($route))->assertOk();
        config(['tinga.design_v2' => false]);
        $this->get(route($route))->assertNotFound();
    }

    public function test_la_revue_affiche_comites_issn_et_doi_seulement_si_defini(): void
    {
        $c = Committee::firstOrCreate(['key' => 'redaction'], ['name' => 'Comité de rédaction', 'position' => 1]);
        CommitteeMember::create(['committee_id' => $c->id, 'name' => 'Membre Unique', 'position' => 1]);

        config(['tinga.doi_prefix' => '']);
        $this->get(route('v2.about'))->assertSee('Membre Unique')->assertSee('3078-3992')->assertDontSee('Préfixe DOI');
        config(['tinga.doi_prefix' => '10.9999/test']);
        $this->get(route('v2.about'))->assertSee('Préfixe DOI')->assertSee('10.9999/test');
    }

    public function test_instructions_listent_les_documents_et_soumettre_l_appel_ouvert(): void
    {
        Document::create(['label' => 'Guide APA test', 'category' => 'apa', 'path' => 'documents/x.pdf', 'size' => 1000, 'position' => 1]);
        $this->get(route('v2.instructions'))->assertSee('Guide APA test');

        Call::create(['title' => 'Appel ouvert test', 'slug' => 'appel-ouvert-test', 'status' => 'published', 'deadline' => now()->addMonth()]);
        $this->get(route('v2.submit-info'))->assertSee('Appel ouvert test')->assertSee('Se connecter pour soumettre');
    }

    public function test_pages_legales_texte_par_defaut_puis_markdown_des_parametres_sans_html(): void
    {
        $this->get(route('v2.legal.privacy'))->assertSee('à faire valider par la revue');
        JournalSetting::put('journal.terms', "## Titre perso\n<script>alert(1)</script>\n[x](javascript:alert(1))");
        $this->get(route('v2.legal.terms'))->assertSee('<h2>Titre perso</h2>', false)
            ->assertDontSee('<script>', false)->assertDontSee('javascript:', false);
    }

    // --- Migration de données -------------------------------------------------------------

    private function migration(): object
    {
        return require base_path('database/migrations/2026_12_15_200001_refonte_c_seed_committees.php');
    }

    public function test_migration_des_comites_est_idempotente_et_ne_touche_pas_aux_donnees_existantes(): void
    {
        // La migration a déjà tourné sur la base de test.
        $this->assertSame(3, Committee::count());
        $this->assertSame(9, Committee::where('key', 'redaction')->first()->members()->count());
        $this->assertSame(7, Committee::where('key', 'gestion')->first()->members()->count());
        $this->assertSame(49, Committee::where('key', 'scientifique')->first()->members()->count());

        $this->migration()->up();
        $this->assertSame(3, Committee::count());
        $this->assertSame(65, CommitteeMember::count());

        // Tables non vides : rien n'est ajouté.
        CommitteeMember::query()->delete();
        $this->migration()->up();
        $this->assertSame(0, CommitteeMember::count());

        // Tables vides : recréées.
        DB::table('committees')->delete();
        $this->migration()->up();
        $this->assertSame(65, CommitteeMember::count());
    }

    // --- Administration -------------------------------------------------------------------

    public function test_acces_admin_par_role(): void
    {
        $manager = $this->user('manager');
        $author = $this->user('author');
        $msg = ContactMessage::create(['name' => 'A', 'email' => 'a@a.test', 'subject' => 'S', 'message' => 'M']);

        foreach (['admin.contact-messages.index', 'admin.committees.index', 'admin.documents.index'] as $r) {
            $this->get(route($r))->assertRedirect('/login');
            $this->actingAs($author)->get(route($r))->assertForbidden();
            $this->actingAs($manager)->get(route($r))->assertOk();
            $this->actingAs($this->user('admin'))->get(route($r))->assertOk();
            auth()->logout();
        }

        // Paramètres et suppression de message : admin seulement.
        $this->actingAs($manager)->get(route('admin.settings.index'))->assertForbidden();
        $this->actingAs($manager)->post(route('admin.contact-messages.destroy', $msg))->assertForbidden();
        $this->assertNotNull($msg->fresh());

        $admin = User::where('email', 'admin@c.test')->first();
        $this->actingAs($admin)->get(route('admin.settings.index'))->assertOk();
        $this->actingAs($admin)->post(route('admin.contact-messages.destroy', $msg))->assertRedirect();
        $this->assertNull($msg->fresh());
    }

    public function test_admin_v2_404_flag_coupe(): void
    {
        config(['tinga.design_v2' => false]);
        $this->actingAs($this->user('admin'))->get(route('admin.contact-messages.index'))->assertNotFound();
    }

    public function test_boite_de_reception_lu_et_traite(): void
    {
        $manager = $this->user('manager');
        $msg = ContactMessage::create(['name' => 'A', 'email' => 'a@a.test', 'subject' => 'Sujet non lu', 'message' => 'M']);

        $this->actingAs($manager)->get(route('admin.contact-messages.index'))->assertSee('tg-ad-unread', false);
        $this->get(route('admin.contact-messages.show', $msg))->assertOk();
        $this->assertNotNull($msg->fresh()->read_at);

        $this->post(route('admin.contact-messages.update', $msg), ['action' => 'handled'])->assertRedirect();
        $this->assertNotNull($msg->fresh()->handled_at);
        $this->post(route('admin.contact-messages.update', $msg), ['action' => 'bidon'])->assertSessionHasErrors('action');
    }

    public function test_ecritures_admin_exigent_le_csrf(): void
    {
        $this->actingAs($this->user('admin'));
        $this->app['env'] = 'production'; // le middleware CSRF est désactivé quand l'appli tourne en test
        $this->withMiddleware();
        $msg = ContactMessage::create(['name' => 'A', 'email' => 'a@a.test', 'subject' => 'S', 'message' => 'M']);
        $this->post(route('admin.contact-messages.destroy', $msg))->assertStatus(419);
        $this->assertNotNull($msg->fresh());
    }

    public function test_crud_membres_de_comite(): void
    {
        $manager = $this->user('manager');
        $c = Committee::where('key', 'gestion')->first();

        $this->actingAs($manager)->post(route('admin.committees.store'), [
            'committee_id' => $c->id, 'name' => 'Nouveau Membre', 'title' => 'Dr', 'position' => 99,
        ])->assertRedirect(route('admin.committees.index'));
        $member = CommitteeMember::where('name', 'Nouveau Membre')->firstOrFail();

        $this->post(route('admin.committees.update', $member), ['committee_id' => $c->id, 'name' => 'Renommé', 'position' => 1]);
        $this->assertSame('Renommé', $member->fresh()->name);
        $this->post(route('admin.committees.store'), ['committee_id' => $c->id, 'name' => ''])->assertSessionHasErrors('name');

        $this->post(route('admin.committees.destroy', $member))->assertRedirect();
        $this->assertNull($member->fresh());
    }

    public function test_televersement_de_documents(): void
    {
        Storage::fake('public');
        $manager = $this->user('manager');

        $this->actingAs($manager)->post(route('admin.documents.store'), [
            'label' => 'Guide', 'category' => 'apa', 'position' => 1,
            'file' => UploadedFile::fake()->create('guide.pdf', 200, 'application/pdf'),
        ])->assertRedirect(route('admin.documents.index'));
        $doc = Document::firstOrFail();
        Storage::disk('public')->assertExists($doc->path);

        $this->post(route('admin.documents.store'), [
            'label' => 'Modèle', 'category' => 'template',
            'file' => UploadedFile::fake()->create('modele.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, Document::count());

        // Refusés : mauvais type, trop gros, fichier manquant.
        $this->post(route('admin.documents.store'), ['label' => 'x', 'category' => 'apa', 'file' => UploadedFile::fake()->create('a.exe', 10, 'application/octet-stream')])->assertSessionHasErrors('file');
        $this->post(route('admin.documents.store'), ['label' => 'x', 'category' => 'apa', 'file' => UploadedFile::fake()->create('gros.pdf', 10241, 'application/pdf')])->assertSessionHasErrors('file');
        $this->post(route('admin.documents.store'), ['label' => 'x', 'category' => 'apa'])->assertSessionHasErrors('file');

        $old = $doc->path;
        $this->post(route('admin.documents.update', $doc), [
            'label' => 'Guide v2', 'category' => 'apa', 'file' => UploadedFile::fake()->create('guide2.pdf', 100, 'application/pdf'),
        ]);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($doc->fresh()->path);

        $path = $doc->fresh()->path;
        $this->post(route('admin.documents.destroy', $doc))->assertRedirect();
        $this->assertNull($doc->fresh());
        Storage::disk('public')->assertMissing($path);
    }

    public function test_enregistrement_des_parametres_de_la_revue(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post(route('admin.settings.update'), [
            'journal_issn' => '1111-2222', 'journal_email' => 'revue@example.test',
            'journal_phones' => "01 02\n\n03 04", 'journal_presentation' => 'Nouvelle **présentation**',
        ])->assertRedirect(route('admin.settings.index'));

        $this->assertSame('1111-2222', tinga_setting('journal.issn'));
        $this->assertSame(['01 02', '03 04'], tinga_setting('journal.phones'));
        $this->get(route('v2.about'))->assertSee('<strong>présentation</strong>', false);
        $this->post(route('admin.settings.update'), ['journal_email' => 'pas-un-courriel'])->assertSessionHasErrors('journal_email');
    }

    public function test_partials_d_accueil_se_rendent(): void
    {
        $this->assertStringContainsString('3078-3992', view('v2.partials.home.journal-card')->render());
        $this->assertStringContainsString('Nous écrire', view('v2.partials.home.contact')->render());
    }
}
