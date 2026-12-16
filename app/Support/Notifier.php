<?php

namespace App\Support;

use App\Mail\NotificationMail;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Refonte H (#54) : point unique de création des notifications. Chaque envoi crée une ligne dans
 * `notifications` (cloche et centre de notifications) puis, selon les préférences du destinataire,
 * envoie un courriel (en file d'attente si QUEUE_CONNECTION n'est pas `sync`).
 * Un échec (base ou courriel) est journalisé par `report()` et ne bloque jamais l'action appelante.
 *
 * Double aveugle : les textes passés ici ne contiennent jamais l'identité d'un auteur pour un
 * évaluateur, ni l'inverse (voir EditorialMailer).
 */
class Notifier
{
    /**
     * Catégories de préférences. `mandatory` : le courriel ne peut pas être désactivé.
     * `roles` : rôles pour lesquels la catégorie est proposée dans « Mon compte ».
     */
    public const CATEGORIES = [
        'decisions' => [
            'label' => 'Décisions et révisions',
            'help' => 'Décision de la rédaction sur votre soumission, demande de révisions.',
            'mandatory' => true,
            'roles' => ['author'],
        ],
        'invitations' => [
            'label' => 'Invitations et relances à évaluer',
            'help' => 'Invitation à évaluer un article et relances de la rédaction.',
            'mandatory' => true,
            'roles' => ['reviewer'],
        ],
        'suivi' => [
            'label' => 'Suivi de mes soumissions',
            'help' => 'Réception de la soumission, passage en évaluation, retrait.',
            'mandatory' => false,
            'roles' => ['author'],
        ],
        'redaction' => [
            'label' => 'Activité éditoriale',
            'help' => 'Nouvelles soumissions, évaluations rendues, invitations déclinées, versions révisées, retards.',
            'mandatory' => false,
            'roles' => ['admin', 'manager'],
        ],
        'messages' => [
            'label' => 'Messages',
            'help' => 'Nouveau message dans un fil de discussion.',
            'mandatory' => false,
            'roles' => ['admin', 'manager', 'author', 'reviewer'],
        ],
        'rappels' => [
            'label' => 'Rappels et échéances',
            'help' => 'Échéances proches ou dépassées (évaluations, révisions, dossiers en retard).',
            'mandatory' => false,
            'roles' => ['admin', 'manager', 'author', 'reviewer'],
        ],
    ];

    /** Catégories proposées à un utilisateur, selon ses rôles. */
    public static function categoriesFor(User $user): array
    {
        return array_filter(self::CATEGORIES, fn ($c) => $user->hasAnyRole($c['roles']));
    }

    public static function emailEnabled(User $user, string $category): bool
    {
        if (self::CATEGORIES[$category]['mandatory'] ?? false) {
            return true;
        }

        return ($user->notification_preferences[$category] ?? 'email') !== 'app';
    }

    /** Rédaction : comptes actifs `admin` ou `manager`. */
    public static function staff(): Collection
    {
        return User::role(['admin', 'manager'])->where('status', User::STATUS_ACTIVE)->get();
    }

    /**
     * @param  string  $event  type de la notification (ex. `review_submitted`)
     * @param  string|null  $url  chemin relatif (`/espace/...`) de la page concernée
     * @param  Mailable|null  $mail  courriel spécifique ; sinon un courriel générique est composé
     * @param  bool  $email  false : notification dans l'application seulement (courriel déjà envoyé ailleurs)
     * @param  string|null  $key  clé d'idempotence : une même clé n'est créée qu'une fois par destinataire et par événement
     * @param  array<string,mixed>  $data
     */
    public static function send(
        User $user,
        string $category,
        string $event,
        string|\Closure $title,
        string|\Closure $body,
        ?string $url = null,
        ?Mailable $mail = null,
        bool $email = true,
        ?string $key = null,
        array $data = [],
    ): ?DatabaseNotification {
        if ($key !== null && self::alreadySent($user, $event, $key)) {
            return null;
        }

        // Refonte J : textes composés dans la langue du destinataire (`users.locale`), pas dans celle de l'auteur de l'action.
        [$title, $body] = Locale::with(Locale::forUser($user), fn () => [value($title), value($body)]);

        $notification = null;
        try {
            $notification = DatabaseNotification::create([
                'id' => (string) Str::uuid(),
                'type' => $event,
                'notifiable_type' => $user->getMorphClass(),
                'notifiable_id' => $user->getKey(),
                'data' => array_merge($data, [
                    'category' => $category, 'title' => $title, 'body' => $body, 'url' => $url, 'key' => $key,
                ]),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

        if ($email && self::emailEnabled($user, $category)) {
            try {
                $mailable = $mail ?? new NotificationMail($title, $body, $url ? url($url) : null, $user->firstname);
                $pending = Mail::to($user);
                config('queue.default') === 'sync' ? $pending->send($mailable) : $pending->queue($mailable);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $notification;
    }

    public static function alreadySent(User $user, string $event, string $key): bool
    {
        return DatabaseNotification::query()
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey())
            ->where('type', $event)
            ->where('data', 'like', '%"key":'.json_encode($key).'%')
            ->exists();
    }
}
