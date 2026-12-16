<?php

namespace App\Support;

use App\Exceptions\InvalidStageTransition;
use App\Models\Submission;
use App\Models\SubmissionEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Machine d'états du circuit éditorial (refonte G, #53). Seules les transitions de
 * `Submission::TRANSITIONS` sont possibles ; toute autre lève `InvalidStageTransition`.
 * Chaque transition journalise un `submission_event` (visible de l'auteur ou interne,
 * selon `SubmissionEvent::AUTHOR_VISIBLE`).
 */
class SubmissionWorkflow
{
    /** Étapes atteignables depuis une étape donnée. */
    public static function next(string $from): array
    {
        return Submission::TRANSITIONS[$from] ?? [];
    }

    public static function allows(string $from, string $to): bool
    {
        return in_array($to, self::next($from), true);
    }

    /** Étape finale : plus aucune transition possible. */
    public static function isFinal(string $stage): bool
    {
        return self::next($stage) === [];
    }

    /** Décision éditoriale -> étape d'arrivée. */
    public static function stageForDecision(string $decision): string
    {
        return match ($decision) {
            Submission::DECISION_ACCEPT => Submission::STAGE_ACCEPTED,
            Submission::DECISION_REVISIONS => Submission::STAGE_REVISIONS,
            Submission::DECISION_REJECT => Submission::STAGE_REJECTED,
        };
    }

    /**
     * Change l'étape (relue sous verrou), applique des attributs complémentaires dans la même
     * transaction et journalise l'événement.
     *
     * @param  array<string,mixed>  $attributes  attributs de la soumission mis à jour avec l'étape
     * @param  array<string,mixed>  $data  données JSON de l'événement
     *
     * @throws InvalidStageTransition
     */
    public function transition(
        Submission $submission,
        string $to,
        ?User $by,
        string $text,
        string $eventType = 'stage_changed',
        array $attributes = [],
        array $data = []
    ): SubmissionEvent {
        return DB::transaction(function () use ($submission, $to, $by, $text, $eventType, $attributes, $data) {
            // Relecture sous verrou : un double clic ou une action concurrente ne peut pas sauter une étape.
            $fresh = Submission::whereKey($submission->getKey())->lockForUpdate()->firstOrFail();
            $from = $fresh->stage;
            if (! self::allows($from, $to)) {
                throw new InvalidStageTransition($from, $to);
            }

            $fresh->forceFill($attributes + ['stage' => $to, 'stage_changed_at' => now()])->save();
            $submission->setRawAttributes($fresh->getAttributes(), true);

            return SubmissionEvent::create([
                'submission_id' => $submission->id,
                'type' => $eventType,
                'text' => $text,
                'user_id' => $by?->id,
                'data' => $data + ['from' => $from, 'stage' => $to],
            ]);
        });
    }

    /** Journalise un événement interne ou visible sans changer d'étape. */
    public static function log(Submission $submission, string $type, string $text, ?User $by, array $data = []): SubmissionEvent
    {
        return SubmissionEvent::create([
            'submission_id' => $submission->id,
            'type' => $type,
            'text' => $text,
            'user_id' => $by?->id,
            'data' => $data ?: null,
        ]);
    }
}
