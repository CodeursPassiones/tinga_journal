<?php

namespace App\Support;

use App\Models\Review;
use App\Models\Submission;
use Illuminate\Support\Collection;

/**
 * Refonte G (#53), double aveugle : rapports tels que l'AUTEUR peut les voir. Aucun nom, courriel
 * ni identifiant d'évaluateur n'en sort : « Évaluateur 1, 2… » (ordre d'assignation), verdict et
 * commentaire destiné à l'auteur. Le commentaire confidentiel et la note ne sont jamais exposés.
 * Les rapports ne sont visibles qu'une fois une décision prise.
 *
 * @return Collection<int, array{label:string,verdict:string,comment:?string,date:?\Illuminate\Support\Carbon}>
 */
class ReviewsForAuthor
{
    public static function for(Submission $submission): Collection
    {
        if ($submission->decided_at === null) {
            return collect();
        }

        $n = 0;

        return $submission->assignments()->with('review')->orderBy('id')->get()
            ->filter(fn ($a) => $a->review?->submitted_at !== null)
            ->map(function ($a) use (&$n) {
                $n++;

                return [
                    'label' => 'Évaluateur '.$n,
                    'verdict' => Review::VERDICTS[$a->review->verdict] ?? '',
                    'comment' => $a->review->comment_author,
                    'date' => $a->review->submitted_at,
                ];
            })->values();
    }
}
