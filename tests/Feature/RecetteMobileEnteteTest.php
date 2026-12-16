<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\Journal;
use App\Models\User;
use App\Models\Volume;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Recette #70 / #71 : menu burger avec « Mon compte » et « Déconnexion », tableaux défilables. */
class RecetteMobileEnteteTest extends TestCase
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
            'firstname' => 'Ama', 'lastname' => ucfirst($role), 'email' => $role.Str::random(6).'@e.test',
            'password' => Str::random(16).'a7',
        ]);
        $u->assignRole($role);

        return $u->fresh();
    }

    public function test_menu_burger_de_l_espace_contient_compte_et_deconnexion(): void
    {
        $html = $this->actingAs($this->user('author'))->get('/espace')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<nav id="tg-ad-side".*class="tg-ad-side-user".*?'.preg_quote(route('logout'), '#').'.*?</nav>#s', $html);
        $this->assertStringContainsString('Mon compte', $html);
        $this->assertStringContainsString('tg-ad-bell-label', $html);
    }

    public function test_menu_burger_de_l_administration_contient_deconnexion(): void
    {
        $html = $this->actingAs($this->user('admin'))->get('/admin/numeros')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#class="tg-ad-side-user".*?'.preg_quote(route('logout'), '#').'.*?</nav>#s', $html);
    }

    public function test_tableau_de_l_administration_est_dans_un_conteneur_defilant(): void
    {
        $journal = Journal::create(['title' => 'T', 'description' => 'R', 'issn' => '3078-3992', 'logo_path' => 'x.png']);
        $volume = Volume::create(['title' => 'Volume 1', 'description' => 'v', 'year' => '2024', 'journal_id' => $journal->id]);
        Issue::create(['title' => 'Numéro 1', 'description' => 'n', 'publication_date' => '2025-06-30', 'volume_id' => $volume->id]);
        $html = $this->actingAs($this->user('admin'))->get('/admin/numeros')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<div class="tg-ad-tablewrap">\s*<table#', $html);
    }
}
