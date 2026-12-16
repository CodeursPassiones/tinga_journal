<?php

namespace App\Exceptions;

use DomainException;

/** Transition d'étape non prévue par la machine d'états du circuit éditorial. */
class InvalidStageTransition extends DomainException
{
    public function __construct(public readonly string $from, public readonly string $to)
    {
        parent::__construct('Transition d\'étape non autorisée : '.$from.' -> '.$to.'.');
    }
}
