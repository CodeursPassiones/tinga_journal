<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class DatabaseDevSeeder extends Seeder
{
    use RefusesProduction;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->refuseInProduction();

        // Mot de passe admin : variable d'environnement SEED_ADMIN_PASSWORD, sinon
        // mot de passe aléatoire affiché une seule fois dans la console.
        $adminPassword = env('SEED_ADMIN_PASSWORD');
        if (empty($adminPassword)) {
            $adminPassword = Str::random(20);
            $this->command?->warn("Mot de passe admin généré (affiché une seule fois) : {$adminPassword}");
        }

        $admin = User::create([
            'firstname' => 'Admin',
            'lastname' => 'Admin',
            'username' => 'Admin',
            'birthdate' => Carbon::now(),
            'gender' => 'Male',
            'email' => 'admin@revue-tinga.com',
            'password' => Hash::make($adminPassword),
        ]);
        $users = User::factory(1)->create();

        $this->call([
            RoleSeeder::class,
            JournalSeeder::class,
            // VolumeSeeder::class,
            // IssueSeeder::class,
            // DisciplineSeeder::class,
            // ArticleSeeder::class,
            // ArticleUserSeeder::class,
        ]);

        $admin_role = Role::where('name', 'admin')->first();
        $author = Role::where('name', 'author')->first();
        $admin->assignRole([$admin_role->id]);
        foreach ($users as $user) {
            $user->assignRole($author->id);
        }
    }
}
