<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventAttachment;
use App\Models\EventSpeaker;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Refonte B (#48) : événements, public et administration. */
class EventsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['tinga.design_v2' => true]);
        Carbon::setTestNow('2026-12-15 10:00:00');
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $role): User
    {
        $u = User::create([
            'firstname' => 'Ama', 'lastname' => 'Test', 'username' => $role, 'email' => $role.'@events.test',
            'password' => Hash::make('mot-de-passe-de-test-events'),
        ]);
        $u->assignRole($role);

        return $u;
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'title' => 'Colloque de test', 'type' => 'Colloque', 'description' => 'Un **texte** <script>x</script>',
            'starts_at' => '2027-01-10', 'ends_at' => '2027-01-12', 'status' => 'published',
        ], $over);
    }

    public function test_a_venir_et_passes(): void
    {
        Event::factory()->create(['title' => 'Futur', 'starts_at' => '2027-02-01', 'ends_at' => null]);
        Event::factory()->create(['title' => 'En cours', 'starts_at' => '2026-12-14', 'ends_at' => '2026-12-16']);
        Event::factory()->create(['title' => 'Termine', 'starts_at' => '2026-11-01', 'ends_at' => '2026-11-02']);
        Event::factory()->create(['title' => 'Brouillon', 'status' => 'draft']);

        $this->get(route('v2.events.index'))->assertOk()
            ->assertSee('Futur')->assertSee('En cours')->assertDontSee('Termine')->assertDontSee('Brouillon');
        $this->get(route('v2.events.index', ['tab' => 'passes']))->assertOk()
            ->assertSee('Termine')->assertDontSee('Futur')->assertDontSee('Brouillon');
    }

    public function test_detail_par_slug_et_brouillon_en_404(): void
    {
        $e = Event::factory()->create(['title' => 'Mon colloque', 'slug' => 'mon-colloque', 'contact' => null, 'description' => '**gras**']);
        EventSpeaker::factory()->create(['event_id' => $e->id, 'name' => 'Pr. Ama Amouzou']);
        EventAttachment::factory()->create(['event_id' => $e->id, 'label' => 'Programme', 'size' => 655360]);
        $draft = Event::factory()->create(['slug' => 'brouillon', 'status' => 'draft']);

        $this->get(route('v2.events.show', 'mon-colloque'))->assertOk()
            ->assertSee('Mon colloque')->assertSee('<strong>gras</strong>', false)
            ->assertSee('Pr. Ama Amouzou')->assertSee('Programme')->assertSee('640 Ko')->assertSee('À venir');
        $this->get(route('v2.events.show', $draft->slug))->assertNotFound();
        $this->get(route('v2.events.show', 'inconnu'))->assertNotFound();
    }

    public function test_flag_coupe_donne_404(): void
    {
        config(['tinga.design_v2' => false]);
        Event::factory()->create(['slug' => 'x']);
        $this->get('/evenements')->assertNotFound();
        $this->get('/evenements/x')->assertNotFound();
    }

    public function test_droits_admin(): void
    {
        $this->get(route('admin.events.index'))->assertRedirect();
        foreach (['admin', 'manager'] as $role) {
            $this->actingAs($this->user($role))->get(route('admin.events.index'))->assertOk();
            auth()->logout();
            User::query()->delete();
        }
        foreach (['author', 'reviewer'] as $role) {
            $this->actingAs($this->user($role))->get(route('admin.events.index'))->assertForbidden();
            $this->post(route('admin.events.store'), $this->payload())->assertForbidden();
            auth()->logout();
            User::query()->delete();
        }
    }

    public function test_creation_avec_intervenants_et_piece_jointe(): void
    {
        $this->actingAs($this->user('manager'))
            ->post(route('admin.events.store'), $this->payload([
                'speakers' => [
                    ['name' => 'Pr. A', 'institution' => 'UK', 'role' => 'Ouverture'],
                    ['name' => 'Dr. B', 'institution' => '', 'role' => ''],
                    ['name' => '', 'institution' => '', 'role' => ''],
                ],
                'attachments' => [
                    ['label' => 'Programme', 'file' => UploadedFile::fake()->create('programme.pdf', 200, 'application/pdf')],
                    ['label' => '', 'file' => null],
                ],
                'image' => UploadedFile::fake()->image('v.jpg', 1600, 600),
            ]))->assertRedirect();

        $event = Event::firstOrFail();
        $this->assertSame('colloque-de-test', $event->slug);
        $this->assertSame(['Pr. A', 'Dr. B'], $event->speakers->pluck('name')->all());
        $this->assertCount(1, $event->attachments);
        Storage::disk('public')->assertExists($event->attachments->first()->path);
        Storage::disk('public')->assertExists($event->image_path);
        $this->assertTrue($event->ends_at->isSameDay('2027-01-12'));
    }

    public function test_modification_retire_un_intervenant_et_une_piece_jointe(): void
    {
        $e = Event::factory()->create();
        EventSpeaker::factory()->create(['event_id' => $e->id, 'name' => 'Garde', 'position' => 0]);
        EventSpeaker::factory()->create(['event_id' => $e->id, 'name' => 'Retire', 'position' => 1]);
        Storage::disk('public')->put('events/attachments/a.pdf', 'x');
        $att = EventAttachment::factory()->create(['event_id' => $e->id, 'path' => 'events/attachments/a.pdf']);

        $this->actingAs($this->user('admin'))
            ->post(route('admin.events.update', $e), $this->payload([
                'speakers' => [['name' => 'Garde']],
                'attachments' => [],
            ]))->assertRedirect();

        $this->assertSame(['Garde'], $e->fresh()->speakers->pluck('name')->all());
        $this->assertDatabaseMissing('event_attachments', ['id' => $att->id]);
        Storage::disk('public')->assertMissing('events/attachments/a.pdf');
    }

    public function test_validation_des_fichiers(): void
    {
        $this->actingAs($this->user('admin'))
            ->post(route('admin.events.store'), $this->payload([
                'attachments' => [
                    ['label' => 'Trop gros', 'file' => UploadedFile::fake()->create('a.pdf', 10241, 'application/pdf')],
                    ['label' => 'Mauvais type', 'file' => UploadedFile::fake()->create('a.docx', 10, 'application/msword')],
                    ['label' => 'Sans fichier'],
                ],
            ]))->assertSessionHasErrors(['attachments.0.file', 'attachments.1.file', 'attachments.2.file']);
        $this->assertSame(0, Event::count());
    }

    public function test_suppression_supprime_les_fichiers(): void
    {
        $e = Event::factory()->create(['image_path' => 'events/images/i.jpg']);
        Storage::disk('public')->put('events/images/i.jpg', 'x');
        Storage::disk('public')->put('events/attachments/a.pdf', 'x');
        EventAttachment::factory()->create(['event_id' => $e->id, 'path' => 'events/attachments/a.pdf']);

        $this->actingAs($this->user('admin'))->post(route('admin.events.destroy', $e))->assertRedirect(route('admin.events.index'));

        $this->assertSame(0, Event::count());
        Storage::disk('public')->assertMissing('events/images/i.jpg');
        Storage::disk('public')->assertMissing('events/attachments/a.pdf');
    }

    public function test_formulaire_admin_s_affiche(): void
    {
        $e = Event::factory()->create();
        $u = $this->user('admin');
        $this->actingAs($u)->get(route('admin.events.create'))->assertOk()->assertSee('Ajouter un intervenant', false);
        $this->actingAs($u)->get(route('admin.events.edit', $e))->assertOk()->assertSee($e->title);
    }
}
