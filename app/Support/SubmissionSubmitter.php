<?php

namespace App\Support;

use App\Mail\SubmissionNotice;
use App\Mail\SubmissionReceived;
use App\Models\Submission;
use App\Models\SubmissionEvent;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Envoi définitif d'une soumission : matricule TINGA-AAAA-NNNN unique (séquence annuelle),
 * étape « reçue », historique, puis courriels (leur échec est journalisé, jamais bloquant).
 */
class SubmissionSubmitter
{
    private const ATTEMPTS = 8;

    public function submit(Submission $submission, User $by): Submission
    {
        for ($try = 1; ; $try++) {
            try {
                // Une transaction par essai : sous PostgreSQL, une violation d'unicité l'invalide.
                DB::transaction(function () use ($submission, $by) {
                    $year = now()->year;
                    $submission->forceFill([
                        'matricule' => self::nextMatricule($year),
                        'stage' => Submission::STAGE_RECEIVED,
                        'stage_changed_at' => now(),
                        'submitted_at' => now(),
                    ])->save();

                    SubmissionEvent::create([
                        'submission_id' => $submission->id,
                        'type' => 'submitted',
                        'text' => 'Soumission reçue sous le matricule '.$submission->matricule.'.',
                        'user_id' => $by->id,
                        'data' => ['stage' => Submission::STAGE_RECEIVED, 'matricule' => $submission->matricule],
                    ]);
                });
                break;
            } catch (UniqueConstraintViolationException $e) {
                // Deux envois simultanés ont pris le même numéro : on recalcule.
                $submission->matricule = null;
                if ($try >= self::ATTEMPTS) {
                    throw $e;
                }
            }
        }

        $this->notify($submission->refresh()->load('author', 'discipline'));
        EditorialMailer::notify('submission_received', $submission);

        return $submission;
    }

    /** Prochain matricule de l'année : plus grand numéro existant + 1, sur 4 chiffres. */
    public static function nextMatricule(int $year): string
    {
        $prefix = 'TINGA-'.$year.'-';
        $last = Submission::where('matricule', 'like', $prefix.'%')
            ->orderByRaw('length(matricule) desc')->orderByDesc('matricule')
            ->value('matricule');
        $n = $last ? (int) substr($last, strlen($prefix)) : 0;

        return $prefix.str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT);
    }

    private function notify(Submission $submission): void
    {
        $send = function ($to, $mailable, string $what) use ($submission) {
            try {
                ($to instanceof \Illuminate\Contracts\Translation\HasLocalePreference ? Mail::to($to) : Mail::to($to)->locale('fr'))->send($mailable);
            } catch (\Throwable $e) {
                report($e);
                logger()->error('Soumission '.$submission->matricule.' : échec d\'envoi du courriel ('.$what.') : '.$e->getMessage());
            }
        };

        $send($submission->author, new SubmissionReceived($submission), 'accusé de réception');
        if ($journal = tinga_setting('journal.email')) {
            $send($journal, new SubmissionNotice($submission), 'notification à la revue');
        }
    }
}
