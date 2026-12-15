<?php

namespace Database\Seeders\Concerns;

use RuntimeException;

/**
 * Les seeders ne doivent JAMAIS tourner en production (données réelles).
 * À appeler en première instruction de run() : $this->refuseInProduction();
 * Voir docs/protection-donnees.md.
 */
trait RefusesProduction
{
    protected function refuseInProduction(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException(
                static::class.' refusé : les seeders sont interdits en production (APP_ENV=production). '
                .'Voir docs/protection-donnees.md.'
            );
        }
    }
}
