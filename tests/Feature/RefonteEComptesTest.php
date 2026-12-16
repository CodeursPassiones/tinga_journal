<?php

namespace Tests\Feature;

use App\Mail\AccountInvitation;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\VerifyEmailAddress;
use App\Rules\Orcid;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\TestCase;

/** Refonte E (#51) : inscription, vérification d'e-mail, invitations, profil, utilisateurs et rôles. */
class RefonteEComptesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['tinga.design_v2' => true]);
        RateLimiter::clear('');
    }

    /** Mot de passe de test généré, jamais écrit en clair dans le code. */
    private function secret(): string
    {
        return Str::random(14).'a7';
    }

    private function user(string $role, ?string $pass = null, array $over = []): User
    {
        $u = User::create(array_merge([
            'firstname' => 'Ama', 'lastname' => ucfirst($role),
            'email' => $role.Str::random(5).'@e.test',
            'password' => $pass ?? $this->secret(),
        ], $over));
        $u->assignRole($role);

        return $u;
    }

    private function payload(array $over = []): array
    {
        $p = $this->secret();

        return array_merge([
            'firstname' => 'Kofi', 'lastname' => 'Mensah', 'email' => 'kofi@example.test',
            'institution' => 'Université de Kara', 'orcid' => '', 'password' => $p,
            'password_confirmation' => $p, 'terms' => '1', 'website' => '',
        ], $over);
    }

    // --- Inscription ----------------------------------------------------------------------

    public function test_inscription_cree_un_auteur_en_attente_et_envoie_la_verification(): void
    {
        Notification::fake();
        $this->get(route('v2.register'))->assertOk()->assertSee('Créer un compte');
        $this->post(route('v2.register.store'), $this->payload(['orcid' => 'https://orcid.org/0000-0002-1825-0097']))
            ->assertRedirect(route('v2.register.done'));

        $u = User::where('email', 'kofi@example.test')->firstOrFail();
        $this->assertSame('pending', $u->status);
        $this->assertTrue($u->hasRole('author'));
        $this->assertNotNull($u->accepted_terms_at);
        $this->assertNull($u->email_verified_at);
        $this->assertSame('0000-0002-1825-0097', $u->orcid);
        $this->assertSame('Université de Kara', $u->institution);
        Notification::assertSentTo($u, VerifyEmailAddress::class);
    }

    public function test_inscription_sans_cgu_est_refusee(): void
    {
        $this->post(route('v2.register.store'), $this->payload(['terms' => null]))->assertSessionHasErrors('terms');
        $this->assertSame(0, User::where('email', 'kofi@example.test')->count());
    }

    public function test_inscription_orcid_invalide_ou_mauvaise_somme_de_controle(): void
    {
        $this->post(route('v2.register.store'), $this->payload(['orcid' => '1234']))->assertSessionHasErrors('orcid');
        $this->post(route('v2.register.store'), $this->payload(['orcid' => '0000-0002-1825-0098']))->assertSessionHasErrors('orcid');
        $this->assertTrue(Orcid::isValid('0000-0002-1825-0097'));
        $this->assertTrue(Orcid::isValid('0000-0001-5109-3700'));
        $this->assertSame(0, User::count());
    }

    public function test_inscription_mot_de_passe_trop_faible(): void
    {
        $this->post(route('v2.register.store'), $this->payload(['password' => 'court1', 'password_confirmation' => 'court1']))
            ->assertSessionHasErrors('password');
        $this->post(route('v2.register.store'), $this->payload(['password' => 'uniquementdeslettres', 'password_confirmation' => 'uniquementdeslettres']))
            ->assertSessionHasErrors('password');
    }

    public function test_courriel_deja_pris_donne_une_reponse_neutre(): void
    {
        Notification::fake();
        $existing = $this->user('author', null, ['email' => 'kofi@example.test', 'firstname' => 'Ancien']);

        $this->post(route('v2.register.store'), $this->payload(['email' => 'KOFI@example.test']))
            ->assertRedirect(route('v2.register.done'))->assertSessionHasNoErrors();

        $this->assertSame(1, User::count());
        $this->assertSame('Ancien', $existing->fresh()->firstname);
        Notification::assertNothingSent();
    }

    public function test_champ_piege_ne_cree_rien(): void
    {
        $this->post(route('v2.register.store'), $this->payload(['website' => 'http://spam.test']))
            ->assertRedirect(route('v2.register.done'));
        $this->assertSame(0, User::count());
    }

    public function test_limitation_de_debit(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post(route('v2.register.store'), $this->payload(['terms' => null]))->assertStatus(302);
        }
        $this->post(route('v2.register.store'), $this->payload(['terms' => null]))->assertStatus(429);
    }

    public function test_echec_d_envoi_n_empeche_pas_la_creation(): void
    {
        Mail::extend('boom', fn () => new FailingTransport());
        config(['mail.mailers.boom' => ['transport' => 'boom'], 'mail.default' => 'boom']);
        Mail::purge();

        $this->post(route('v2.register.store'), $this->payload())->assertRedirect(route('v2.register.done'));
        $this->assertSame('pending', User::where('email', 'kofi@example.test')->value('status'));
    }

    public function test_inscription_reservee_aux_visiteurs(): void
    {
        $this->actingAs($this->user('author'))->get(route('v2.register'))->assertRedirect();
    }

    // --- Vérification d'e-mail et connexion ----------------------------------------------

    private function pendingUser(string $pass): User
    {
        return $this->user('author', $pass, ['status' => 'pending', 'email' => 'p@e.test']);
    }

    private function verifyUrl(User $u, $expires = null): string
    {
        return URL::temporarySignedRoute('verification.verify', $expires ?? now()->addHour(), [
            'id' => $u->id, 'hash' => sha1($u->email),
        ]);
    }

    public function test_verification_active_le_compte_et_permet_la_connexion(): void
    {
        $pass = $this->secret();
        $u = $this->pendingUser($pass);

        $this->postJson('/login', ['email' => 'p@e.test', 'password' => $pass])
            ->assertJson(['ok' => false])->assertJsonFragment(['message' => 'Confirmez d\'abord votre adresse électronique grâce au lien reçu par courriel.']);
        $this->assertGuest();

        $this->get($this->verifyUrl($u))->assertRedirect(route('login'));
        $u->refresh();
        $this->assertSame('active', $u->status);
        $this->assertNotNull($u->email_verified_at);

        $this->postJson('/login', ['email' => 'p@e.test', 'password' => $pass])
            ->assertJson(['ok' => true, 'redirect' => route('espace.dashboard')]);
        $this->assertAuthenticatedAs($u);
    }

    public function test_verification_lien_invalide_expire_ou_falsifie(): void
    {
        $u = $this->pendingUser($this->secret());
        $this->get($this->verifyUrl($u, now()->subMinute()))->assertForbidden();
        $this->get($this->verifyUrl($u).'x')->assertForbidden();
        $this->get(route('verification.verify', ['id' => $u->id, 'hash' => sha1($u->email)]))->assertForbidden();
        $bad = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $u->id, 'hash' => 'deadbeef']);
        $this->get($bad)->assertForbidden();
        $this->assertSame('pending', $u->fresh()->status);
    }

    public function test_renvoi_de_verification_reponse_neutre(): void
    {
        Notification::fake();
        $u = $this->pendingUser($this->secret());
        $this->post(route('v2.verification.resend'), ['email' => 'p@e.test'])->assertRedirect(route('v2.register.done'));
        $this->post(route('v2.verification.resend'), ['email' => 'inconnu@e.test'])->assertRedirect(route('v2.register.done'));
        Notification::assertSentToTimes($u, VerifyEmailAddress::class, 1);
    }

    public function test_comptes_existants_ne_sont_pas_bloques(): void
    {
        $pass = $this->secret();
        // Compte historique : ni statut ni e-mail vérifié renseignés (défaut de colonne « active »).
        $old = $this->user('admin', $pass, ['email' => 'old@e.test']);
        $this->assertNull($old->email_verified_at);
        $this->assertSame('active', $old->fresh()->status);
        $this->postJson('/login', ['email' => 'old@e.test', 'password' => $pass])->assertJson(['ok' => true]);
    }

    // --- Invitations ----------------------------------------------------------------------

    private function sendInvitation(array $over = []): array
    {
        Mail::fake();
        $admin = $this->user('admin');
        $this->actingAs($admin)->post(route('admin.users-roles.invite'), array_merge([
            'firstname' => 'Aïcha', 'lastname' => 'Ouro', 'email' => 'aicha@e.test', 'role' => 'reviewer',
        ], $over))->assertSessionHasNoErrors();

        $url = null;
        Mail::assertSent(AccountInvitation::class, function ($m) use (&$url) {
            $url = $m->url;

            return $m->hasTo('aicha@e.test');
        });

        return [$admin, User::where('email', 'aicha@e.test')->firstOrFail(), $url];
    }

    public function test_invitation_cree_un_invite_avec_role_et_lien_signe_de_7_jours(): void
    {
        [, $invitee, $url] = $this->sendInvitation();
        $this->assertSame('invited', $invitee->status);
        $this->assertNotNull($invitee->invited_at);
        $this->assertTrue($invitee->hasRole('reviewer'));

        parse_str(parse_url($url, PHP_URL_QUERY), $q);
        $this->assertEqualsWithDelta(now()->addDays(7)->timestamp, (int) $q['expires'], 10);

        $this->get($url)->assertOk()->assertSee('Activer votre compte')->assertSee('aicha@e.test');
    }

    public function test_invite_active_son_compte(): void
    {
        [, $invitee, $url] = $this->sendInvitation();
        $pass = $this->secret();

        $this->post($url, ['password' => $pass, 'password_confirmation' => $pass])->assertSessionHasErrors('terms');
        $this->post($url, ['password' => 'faible', 'password_confirmation' => 'faible', 'terms' => '1'])->assertSessionHasErrors('password');
        $this->assertSame('invited', $invitee->fresh()->status);

        $this->post($url, ['password' => $pass, 'password_confirmation' => $pass, 'terms' => '1'])->assertRedirect(route('login'));
        $invitee->refresh();
        $this->assertSame('active', $invitee->status);
        $this->assertNotNull($invitee->accepted_terms_at);
        $this->assertNotNull($invitee->email_verified_at);
        auth()->logout();
        $this->postJson('/login', ['email' => 'aicha@e.test', 'password' => $pass])->assertJson(['ok' => true]);

        // Le lien ne sert qu'une fois.
        auth()->logout();
        $this->get($url)->assertStatus(410);
    }

    public function test_invitation_expiree_ou_falsifiee(): void
    {
        [, $invitee, $url] = $this->sendInvitation();
        $t = $invitee->invited_at->timestamp;

        $expired = URL::temporarySignedRoute('v2.invitation.show', now()->subMinute(), ['user' => $invitee->id, 't' => $t]);
        $this->get($expired)->assertForbidden();
        $this->get($url.'0')->assertForbidden();
        $this->get(route('v2.invitation.show', ['user' => $invitee->id, 't' => $t]))->assertForbidden();
        $this->post(route('v2.invitation.accept', ['user' => $invitee->id, 't' => $t]), [])->assertForbidden();
    }

    public function test_reinviter_invalide_les_anciens_liens(): void
    {
        [$admin, $invitee, $old] = $this->sendInvitation();
        $this->travel(5)->seconds();
        Mail::fake();
        $this->actingAs($admin)->post(route('admin.users-roles.reinvite', $invitee))->assertSessionHasNoErrors();
        $new = null;
        Mail::assertSent(AccountInvitation::class, function ($m) use (&$new) { $new = $m->url; return true; });

        $this->get($old)->assertStatus(410);
        $this->get($new)->assertOk();
    }

    public function test_invitation_refuse_un_courriel_deja_actif(): void
    {
        Mail::fake();
        $admin = $this->user('admin');
        $this->user('author', null, ['email' => 'deja@e.test']);
        $this->actingAs($admin)->post(route('admin.users-roles.invite'), [
            'firstname' => 'A', 'lastname' => 'B', 'email' => 'deja@e.test', 'role' => 'author',
        ])->assertSessionHasErrors('email');
        Mail::assertNothingSent();
    }

    public function test_invitation_role_admin_non_proposable(): void
    {
        Mail::fake();
        $this->actingAs($this->user('admin'))->post(route('admin.users-roles.invite'), [
            'firstname' => 'A', 'lastname' => 'B', 'email' => 'x@e.test', 'role' => 'admin',
        ])->assertSessionHasErrors('role');
    }

    public function test_invitation_echec_d_envoi_est_signale_sans_perdre_le_compte(): void
    {
        Mail::extend('boom', fn () => new FailingTransport());
        $admin = $this->user('admin');
        config(['mail.mailers.boom' => ['transport' => 'boom'], 'mail.default' => 'boom']);
        Mail::purge();
        $this->actingAs($admin)->post(route('admin.users-roles.invite'), [
            'firstname' => 'A', 'lastname' => 'B', 'email' => 'x@e.test', 'role' => 'author',
        ])->assertSessionHas('warning');
        $this->assertSame('invited', User::where('email', 'x@e.test')->value('status'));
    }

    // --- Profil ---------------------------------------------------------------------------

    public function test_profil_modifie_les_champs_mais_pas_le_courriel(): void
    {
        $u = $this->user('author', null, ['email' => 'fixe@e.test']);
        $this->actingAs($u)->get(route('espace.account'))->assertOk()->assertSee('Mon compte')->assertSee('fixe@e.test');
        $this->post(route('espace.profile.update'), [
            'firstname' => 'Nouveau', 'lastname' => 'Nom', 'institution' => 'Univ. de Lomé',
            'orcid' => '0000-0002-1825-0097', 'bio' => 'Linguiste.', 'locale' => 'en', 'email' => 'pirate@e.test',
        ])->assertRedirect(route('espace.account'));
        $u->refresh();
        $this->assertSame('Nouveau', $u->firstname);
        $this->assertSame('en', $u->locale);
        $this->assertSame('0000-0002-1825-0097', $u->orcid);
        $this->assertSame('fixe@e.test', $u->email);
    }

    public function test_profil_bio_trop_longue_refusee(): void
    {
        $u = $this->user('author');
        $base = ['firstname' => 'A', 'lastname' => 'B', 'locale' => 'fr'];
        $this->actingAs($u)->post(route('espace.profile.update'), $base + ['bio' => str_repeat('a', 256)])->assertSessionHasErrors('bio');
        $this->post(route('espace.profile.update'), $base + ['bio' => str_repeat('a', 255)])->assertSessionHasNoErrors();
        $this->post(route('espace.profile.update'), array_merge($base, ['locale' => 'de']))->assertSessionHasErrors('locale');
        $this->post(route('espace.profile.update'), array_merge($base, ['orcid' => 'abc']))->assertSessionHasErrors('orcid');
    }

    public function test_profil_changement_de_mot_de_passe(): void
    {
        $old = $this->secret();
        $new = $this->secret();
        $u = $this->user('author', $old);
        $this->actingAs($u);

        $this->post(route('espace.profile.password'), ['current_password' => 'faux'.$old, 'password' => $new, 'password_confirmation' => $new])
            ->assertSessionHasErrors('current_password');
        $this->post(route('espace.profile.password'), ['current_password' => $old, 'password' => 'court1', 'password_confirmation' => 'court1'])
            ->assertSessionHasErrors('password');
        $this->post(route('espace.profile.password'), ['current_password' => $old, 'password' => $new, 'password_confirmation' => $new])
            ->assertSessionHasNoErrors();
        $this->assertTrue(\Hash::check($new, $u->fresh()->password));
    }

    public function test_profil_exige_la_connexion_et_le_csrf(): void
    {
        $this->get(route('espace.account'))->assertRedirect(route('login'));
        $this->post(route('espace.profile.update'), [])->assertRedirect(route('login'));
    }

    // --- Administration -------------------------------------------------------------------

    public function test_administration_reservee_a_l_admin(): void
    {
        $this->get(route('admin.users-roles.index'))->assertRedirect(route('login'));
        foreach (['manager', 'author', 'reviewer'] as $role) {
            $u = $this->user($role);
            $this->actingAs($u)->get(route('admin.users-roles.index'))->assertForbidden();
            $this->post(route('admin.users-roles.suspend', $u))->assertForbidden();
            $this->post(route('admin.users-roles.invite'), [])->assertForbidden();
        }
    }

    public function test_liste_filtrable(): void
    {
        $admin = $this->user('admin');
        $this->user('reviewer', null, ['firstname' => 'Zoé', 'lastname' => 'Rapporteuse', 'email' => 'zoe@e.test']);
        $this->user('author', null, ['firstname' => 'Paul', 'lastname' => 'Auteur', 'email' => 'paul@e.test', 'status' => 'suspended']);
        $this->actingAs($admin);

        $this->get(route('admin.users-roles.index'))->assertOk()->assertSee('Zoé')->assertSee('Paul');
        $this->get(route('admin.users-roles.index', ['role' => 'reviewer']))->assertSee('Zoé')->assertDontSee('Paul');
        $this->get(route('admin.users-roles.index', ['status' => 'suspended']))->assertSee('Paul')->assertDontSee('Zoé');
        $this->get(route('admin.users-roles.index', ['q' => 'ZOE@']))->assertSee('Zoé')->assertDontSee('Paul');
        $this->get(route('admin.users-roles.index', ['role' => 'inconnu']))->assertSessionHasErrors('role');
    }

    public function test_attribution_de_roles_multiples(): void
    {
        $admin = $this->user('admin');
        $u = $this->user('author');
        $this->actingAs($admin)->get(route('admin.users-roles.show', $u))->assertOk();
        $this->post(route('admin.users-roles.roles', $u), ['roles' => ['author', 'reviewer']])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['author', 'reviewer'], $u->fresh()->getRoleNames()->all());
        $this->post(route('admin.users-roles.roles', $u), ['roles' => []])->assertSessionHasErrors('roles');
        $this->post(route('admin.users-roles.roles', $u), ['roles' => ['superuser']])->assertSessionHasErrors();
    }

    public function test_un_admin_ne_peut_pas_se_retirer_son_role_ni_se_suspendre(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post(route('admin.users-roles.roles', $admin), ['roles' => ['author']])->assertSessionHasErrors('roles');
        $this->assertTrue($admin->fresh()->hasRole('admin'));
        $this->post(route('admin.users-roles.suspend', $admin))->assertSessionHasErrors('status');
        $this->post(route('admin.users-roles.destroy', $admin))->assertSessionHasErrors('status');
        $this->assertSame('active', $admin->fresh()->status);
        $this->assertNotNull(User::find($admin->id));
    }

    public function test_un_admin_peut_retirer_le_role_d_un_autre_admin_tant_qu_il_en_reste_un(): void
    {
        $a = $this->user('admin');
        $b = $this->user('admin');
        $this->actingAs($a)->post(route('admin.users-roles.roles', $b), ['roles' => ['author']])->assertSessionHasNoErrors();
        $this->assertFalse($b->fresh()->hasRole('admin'));
        $this->assertTrue($a->fresh()->hasRole('admin'));
    }

    public function test_dernier_admin_actif_protege_meme_si_l_acteur_est_suspendu_entre_temps(): void
    {
        // L'acteur reste connecté mais n'est plus actif : la cible est alors le dernier admin actif.
        $actor = $this->user('admin');
        $last = $this->user('admin');
        $actor->forceFill(['status' => 'invited'])->save();
        $this->actingAs($actor)->post(route('admin.users-roles.roles', $last), ['roles' => ['author']])->assertSessionHasErrors('roles');
        $this->post(route('admin.users-roles.suspend', $last))->assertSessionHasErrors('status');
        $this->post(route('admin.users-roles.destroy', $last))->assertSessionHasErrors('status');
        $this->assertTrue($last->fresh()->hasRole('admin'));
        $this->assertSame('active', $last->fresh()->status);
    }

    public function test_suspension_bloque_la_connexion_et_la_session_en_cours(): void
    {
        $pass = $this->secret();
        $admin = $this->user('admin');
        $u = $this->user('author', $pass, ['email' => 's@e.test']);

        $this->actingAs($admin)->post(route('admin.users-roles.suspend', $u))->assertSessionHasNoErrors();
        $this->assertSame('suspended', $u->fresh()->status);

        auth()->logout();
        $this->postJson('/login', ['email' => 's@e.test', 'password' => $pass])
            ->assertJson(['ok' => false])->assertJsonFragment(['message' => 'Votre compte est suspendu. Contactez la rédaction pour le réactiver.']);
        $this->assertGuest();
        // Mauvais mot de passe : message générique, rien n'est révélé.
        $this->postJson('/login', ['email' => 's@e.test', 'password' => 'x'.$pass])->assertJsonFragment(['message' => 'Adresse e-mail ou mot de passe invalide.']);

        // Session déjà ouverte : coupée à la requête suivante.
        $this->actingAs($u->fresh())->get(route('espace.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($admin)->post(route('admin.users-roles.reactivate', $u))->assertSessionHasNoErrors();
        auth()->logout();
        $this->postJson('/login', ['email' => 's@e.test', 'password' => $pass])->assertJson(['ok' => true]);
    }

    public function test_pas_de_suppression_d_un_utilisateur_avec_soumission(): void
    {
        $admin = $this->user('admin');
        $withSub = $this->user('author');
        Submission::factory()->create(['user_id' => $withSub->id]);
        $free = $this->user('author');

        $this->actingAs($admin)->post(route('admin.users-roles.destroy', $withSub))->assertSessionHasErrors('status');
        $this->assertNotNull(User::find($withSub->id));
        $this->post(route('admin.users-roles.destroy', $free))->assertRedirect(route('admin.users-roles.index'));
        $this->assertNull(User::find($free->id));
    }

    public function test_menu_pointe_vers_la_nouvelle_administration(): void
    {
        $this->actingAs($this->user('admin'))->get(route('espace.dashboard'))
            ->assertOk()->assertSee(route('admin.users-roles.index'), false)->assertSee(route('espace.account'), false);
    }

    public function test_liens_creer_un_compte(): void
    {
        $this->get('/login')->assertOk()->assertSee(route('v2.register'), false);
        $this->get(route('v2.submit-info'))->assertOk()->assertSee(route('v2.register'), false);
    }

    // --- Drapeau coupé : v1 inchangée ------------------------------------------------------

    public function test_404_quand_design_v2_est_coupe(): void
    {
        config(['tinga.design_v2' => false]);
        $admin = $this->user('admin');
        $this->get('/inscription')->assertNotFound();
        $this->post('/inscription', [])->assertNotFound();
        $this->get('/inscription/confirmation')->assertNotFound();
        $this->get('/invitation/1')->assertNotFound();
        $this->actingAs($admin);
        $this->get('/espace/mon-compte')->assertNotFound();
        $this->get('/admin/utilisateurs')->assertNotFound();
    }

    public function test_v1_inchangee_connexion_admin_et_liste_des_utilisateurs(): void
    {
        config(['tinga.design_v2' => false]);
        $pass = $this->secret();
        $admin = $this->user('admin', $pass, ['email' => 'adm@e.test']);
        $author = $this->user('author', $pass, ['email' => 'aut@e.test']);

        $this->postJson('/login', ['email' => 'aut@e.test', 'password' => $pass])
            ->assertJson(['ok' => false, 'message' => "Vous n'avez pas le droit de vous connecter"]);
        $this->postJson('/login', ['email' => 'adm@e.test', 'password' => $pass])->assertJson(['ok' => true])->assertJsonMissing(['redirect']);
        $this->get(route('admin.users.list'))->assertOk();
    }
}

/** Transport d'e-mail qui échoue toujours (simule un SMTP injoignable). */
class FailingTransport extends AbstractTransport
{
    protected function doSend(SentMessage $message): void
    {
        throw new \RuntimeException('SMTP injoignable');
    }

    public function __toString(): string
    {
        return 'failing://';
    }
}
