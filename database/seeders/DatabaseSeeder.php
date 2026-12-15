<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\Journal;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use RefusesProduction;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->refuseInProduction();

        $admin = User::create([
            'firstname' => 'Admin',
            'lastname' => 'Admin',
            'username' => 'Admin',
            'birthdate' => Carbon::now(),
            'gender' => 'Male',
            'email' => 'admin@revue-tinga.com',
            'password' => Hash::make($this->motDePasse('admin')),
        ]);
        $maintainer = User::create([
            'firstname' => 'Maintainer',
            'lastname' => 'Maintainer',
            'username' => 'Maintainer',
            'birthdate' => Carbon::now(),
            'gender' => 'Male',
            'email' => 'maintainer@revue-tinga.com',
            'password' => Hash::make($this->motDePasse('maintainer')),
        ]);

        $journal = User::create([
            'firstname' => 'Journal',
            'lastname' => 'Journal',
            'username' => 'Journal',
            'birthdate' => Carbon::now(),
            'gender' => 'Male',
            'email' => 'journal@revue-tinga.com',
            'password' => Hash::make($this->motDePasse('journal')),
        ]);

        Journal::create([
            'title' => 'Tinga',
            'description' => '',
            'issn' => '',
            'logo_path' => '',
        ]);

        $this->call([
            RoleSeeder::class,
        ]);

        $admin_role = Role::where('name', 'admin')->first();
        $admin->assignRole([$admin_role->id]);
        $maintainer->assignRole([$admin_role->id]);
        $journal->assignRole([$admin_role->id]);
    }

    /**
     * Mot de passe d'un compte de démonstration : SEED_ADMIN_PASSWORD si défini,
     * sinon aléatoire, affiché une seule fois. Jamais de mot de passe en clair dans le code.
     */
    private function motDePasse(string $compte): string
    {
        $password = env('SEED_ADMIN_PASSWORD');
        if (empty($password)) {
            $password = Str::random(20);
            $this->command?->warn("Mot de passe du compte {$compte} (affiché une seule fois) : {$password}");
        }

        return $password;
    }
}
