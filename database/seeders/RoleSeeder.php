<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    use RefusesProduction;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->refuseInProduction();

        // ensemble des permissins
        $permissions_list = [
            // Article
            'voir-article',
            'écrire-article',
            'créer-article',
            // Journal
            'voir-Journal',
            'écrire-Journal',
            'créer-Journal',

            // User
            'voir-user',
            'écrire-user',
            'créer-user',
        ];
        $authors_permissions_list = [
            // Article
            'voir-article',
            'créer-article',
        ];
        $reviewers_permissions_list = [
            // Article
            'voir-article',
            'écrire-article',
        ];

        // Création des permission
        foreach ($permissions_list as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
        // Création des roles
        $author = Role::firstOrCreate(['name' => 'author', 'guard_name' => 'web']);
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $reviewer = Role::firstOrCreate(['name' => 'reviewer', 'guard_name' => 'web']);

        // Récupération des permissions (seulement celles de cette liste : les migrations en ajoutent d'autres)
        $all_permissions = Permission::whereIn('name', $permissions_list)->get();
        $author_permissions = $all_permissions->whereIn('name', $authors_permissions_list);

        $reviewer_permissions = $all_permissions->whereIn('name', $reviewers_permissions_list);

        // Synchronisation de chque permission aux roles créés
        $author->givePermissionTo($author_permissions);
        $reviewer->givePermissionTo($reviewer_permissions);
        $admin->givePermissionTo($permissions_list);
    }
}
