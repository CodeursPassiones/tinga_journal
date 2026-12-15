<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Refonte 0 (#46) : rôles `manager` et `reviewer` et permissions du circuit éditorial.
 * Idempotent (firstOrCreate), rien n'est supprimé ni retiré à un rôle existant.
 * Les rôles `admin` et `author` ne sont PAS créés ici (ils existent en production) :
 * on leur ajoute seulement les permissions s'ils existent.
 */
return new class extends Migration {
    private const GUARD = 'web';

    public const PERMISSIONS = [
        'gérer-soumissions',
        'décider-soumission',
        'gérer-numéros',
        'gérer-contenus',
        'gérer-utilisateurs-rôles',
        'évaluer-soumission',
        'soumettre-article',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);
        }

        $manager = Role::firstOrCreate(['name' => 'manager', 'guard_name' => self::GUARD]);
        $reviewer = Role::firstOrCreate(['name' => 'reviewer', 'guard_name' => self::GUARD]);

        $manager->givePermissionTo(['gérer-soumissions', 'gérer-numéros', 'gérer-contenus']);
        $reviewer->givePermissionTo(['évaluer-soumission']);

        if ($admin = Role::where('name', 'admin')->where('guard_name', self::GUARD)->first()) {
            $admin->givePermissionTo(self::PERMISSIONS);
        }
        if ($author = Role::where('name', 'author')->where('guard_name', self::GUARD)->first()) {
            $author->givePermissionTo(['soumettre-article']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime ni rôle ni permission.
    }
};
