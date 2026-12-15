<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * LECTURE SEULE : repère les comptes dont le mot de passe est encore « secret »
 * (valeur par défaut de la migration users). N'affiche jamais de hash.
 */
class TingaMotsDePasseParDefaut extends Command
{
    protected $signature = 'tinga:mots-de-passe-par-defaut';

    protected $description = 'Liste (id et rôles) les utilisateurs dont le mot de passe est le défaut « secret » (lecture seule)';

    public function handle(): int
    {
        $rows = [];
        User::query()->select(['id', 'password'])->with('roles')->orderBy('id')->each(function (User $user) use (&$rows) {
            try {
                $parDefaut = Hash::check('secret', $user->getAuthPassword());
            } catch (\RuntimeException) {
                $parDefaut = false; // hash non bcrypt : ce n'est pas le défaut de la migration
            }
            if ($parDefaut) {
                $rows[] = [$user->id, $user->roles->pluck('name')->implode(', ') ?: '(aucun)'];
            }
        });

        if (! $rows) {
            $this->info('Aucun utilisateur n\'a le mot de passe par défaut.');

            return self::SUCCESS;
        }

        $this->table(['id', 'rôles'], $rows);
        $this->error(count($rows).' utilisateur(s) avec le mot de passe par défaut : à changer.');

        return self::FAILURE;
    }
}
