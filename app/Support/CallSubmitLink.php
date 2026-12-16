<?php

namespace App\Support;

use App\Models\Call;
use Illuminate\Support\Facades\Route;

/**
 * Cible du bouton « Soumettre pour cet appel » : l'assistant de soumission s'il existe (lot F),
 * sinon la page « Soumettre un article » (lot C), sinon la connexion.
 */
class CallSubmitLink
{
    public static function url(Call $call): string
    {
        if (Route::has('espace.submissions.create')) {
            return route('espace.submissions.create', ['call' => $call->id]);
        }
        if (Route::has('v2.submit-info')) {
            return route('v2.submit-info');
        }

        return route('login');
    }
}
