<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Menus du design v2 (en-tête public, pied de page, administration, espace).
 *
 * Règle : une entrée pointe vers la route de la refonte SI elle existe (Route::has),
 * sinon vers la route existante de repli, sinon elle est masquée. Un lot qui ajoute sa
 * route (voir docs/refonte/cahier-des-charges.md) fait donc apparaître son entrée sans
 * toucher à ce fichier.
 */
class Menu
{
    /** URL d'une route si elle existe, sinon du repli, sinon null (entrée masquée). */
    public static function url(string $route, ?string $fallback = null): ?string
    {
        foreach ([$route, $fallback] as $name) {
            if ($name !== null && Route::has($name)) {
                return route($name);
            }
        }

        return null;
    }

    /** @return array<int, array{key:string,label:string,url:string,active:bool}> */
    public static function publicNav(): array
    {
        $entries = [
            ['home', 'Accueil', 'home', null, ['home']],
            ['about', 'La revue', 'v2.about', 'web.administration.about', ['v2.about', 'web.administration.*']],
            ['issues', 'Numéros', 'v2.issues.index', 'web.volumes.list', ['v2.issues.*', 'web.volumes.*', 'web.issues.*', 'web.articles.*']],
            ['authors', 'Auteurs', 'v2.instructions', 'web.instructions.normes', ['v2.instructions', 'v2.submit-info', 'web.instructions.*']],
            ['events', 'Événements', 'v2.events.index', null, ['v2.events.*']],
            ['news', 'Actualités', 'v2.news.index', null, ['v2.news.*', 'v2.calls.*']],
            ['contact', 'Contact', 'v2.contact.show', null, ['v2.contact.*']],
        ];

        return static::build($entries);
    }

    /** Bouton « Soumettre un article » (masqué tant qu'aucune page n'existe). */
    public static function submitUrl(): ?string
    {
        return static::url('v2.submit-info', 'espace.submissions.create');
    }

    /**
     * Lien « English » / « Français » (lot J : route `lang.switch`) : bascule vers l'autre langue puis
     * revient sur la page courante (chemin relatif, sans le paramètre `lang`).
     */
    public static function languageUrl(): ?string
    {
        if (! Route::has('lang.switch')) {
            return null;
        }
        $query = request()->query();
        unset($query[Locale::QUERY_PARAM]);
        $path = '/'.ltrim(request()->path(), '/').($query ? '?'.http_build_query($query) : '');

        return route('lang.switch', ['locale' => Locale::other(), 'retour' => $path], false);
    }

    /** Lien « Connexion » ou « Mon espace » de l'en-tête. */
    public static function accountLink(?User $user): array
    {
        if ($user) {
            return ['label' => __('Mon espace'), 'url' => static::url('espace.dashboard', 'admin.articles.list')];
        }

        return ['label' => __('Connexion'), 'url' => route('login')];
    }

    /** Colonne « Accès » du pied de page. @return array<int, array{label:string,url:string}> */
    public static function footerAccess(?User $user = null): array
    {
        $items = [
            ['Espace éditorial', $user ? static::url('espace.dashboard', 'admin.articles.list') : route('login')],
            ['Flux RSS', static::url('v2.news.rss')],
        ];

        return array_values(array_map(
            fn ($i) => ['label' => __($i[0]), 'url' => $i[1]],
            array_filter($items, fn ($i) => $i[1] !== null)
        ));
    }

    /**
     * Entrées de l'espace /espace, regroupées, selon les rôles de l'utilisateur.
     * [clé, libellé, route, repli, rôles autorisés, motifs de route actifs, groupe]
     *
     * @return array<int, array{title:?string,items:array<int, array{key:string,label:string,url:string,active:bool}>}>
     */
    public static function espace(User $user): array
    {
        $staff = ['admin', 'manager'];
        $defs = [
            ['dashboard', 'Tableau de bord', 'espace.dashboard', null, ['admin', 'manager', 'reviewer', 'author'], ['espace.dashboard'], null],

            ['submissions', 'Mes soumissions', 'espace.submissions.index', null, ['author'], ['espace.submissions.*'], 'Auteur'],
            ['submit', 'Soumettre un article', 'espace.submissions.create', null, ['author'], ['espace.submissions.create'], 'Auteur'],

            ['reviews', 'Mes évaluations', 'espace.reviews.index', null, ['reviewer'], ['espace.reviews.*'], 'Évaluation'],

            ['pipeline', 'Circuit éditorial', 'espace.pipeline.index', null, $staff, ['espace.pipeline.*'], 'Rédaction'],
            ['submissions-received', 'Soumissions reçues', 'admin.submissions.index', null, $staff, ['admin.submissions.*'], 'Rédaction'],
            ['dossier', 'Dossiers de soumission', 'espace.dossier.index', null, $staff, ['espace.dossier.*'], 'Rédaction'],
            ['editor', "Éditeur d'article", 'admin.editor.index', null, $staff, ['admin.editor.*'], 'Rédaction'],
            ['issue-list', 'Numéros', 'admin.issues-v2.index', null, $staff, ['admin.issues-v2.*'], 'Rédaction'],
            ['issue-new', 'Créer un numéro', 'admin.issues-v2.create', null, $staff, ['admin.issues-v2.create'], 'Rédaction'],
            ['articles', 'Articles', 'admin.articles.list', null, $staff, [], 'Rédaction'],

            ['news', 'Actualités', 'admin.news.index', null, $staff, ['admin.news.*'], 'Contenus'],
            ['calls', 'Appels à contributions', 'admin.calls.index', null, $staff, ['admin.calls.*'], 'Contenus'],
            ['events', 'Événements', 'admin.events.index', null, $staff, ['admin.events.*'], 'Contenus'],
            ['contact', 'Messages de contact', 'admin.contact-messages.index', null, $staff, ['admin.contact-messages.*'], 'Contenus'],
            ['committees', 'Comités', 'admin.committees.index', null, $staff, ['admin.committees.*'], 'Contenus'],
            ['documents', 'Documents', 'admin.documents.index', null, $staff, ['admin.documents.*'], 'Contenus'],

            ['users', 'Utilisateurs & rôles', 'admin.users-roles.index', 'admin.users.list', ['admin'], ['admin.users-roles.*', 'admin.users.*'], 'Gestion'],
            ['settings', 'Paramètres de la revue', 'admin.settings.index', null, ['admin'], ['admin.settings.*'], 'Gestion'],
            ['disciplines', 'Disciplines', 'admin.disciplines.list', null, $staff, ['admin.disciplines.*'], 'Gestion'],
            ['volumes', 'Volumes', 'admin.volumes.list', null, $staff, ['admin.volumes.*'], 'Gestion'],
        ];

        $groups = [];
        foreach ($defs as [$key, $label, $route, $fallback, $roles, $patterns, $group]) {
            if (! $user->hasAnyRole($roles)) {
                continue;
            }
            if ($url = static::url($route, $fallback)) {
                $groups[$group ?? ''][] = [
                    'key' => $key,
                    'label' => __($label),
                    'url' => $url,
                    'active' => $patterns !== [] ? request()->routeIs(...$patterns) : false,
                ];
            }
        }

        $out = [];
        foreach ($groups as $title => $items) {
            $out[] = ['title' => $title === '' ? null : __($title), 'group' => $title === '' ? null : $title, 'items' => $items];
        }

        return $out;
    }

    /** Lien « Mon compte » : page de l'espace (lot E), sinon page d'administration pour la rédaction/gestion. */
    public static function accountUrl(User $user): ?string
    {
        return static::url('espace.account', $user->hasAnyRole(['admin', 'manager']) ? 'admin.account.settings' : null);
    }

    /** Lien vers l'administration (rédaction et gestion seulement). */
    public static function adminUrl(User $user): ?string
    {
        return $user->hasAnyRole(['admin', 'manager']) ? static::url('admin.articles.list') : null;
    }

    public static function notificationsUrl(): ?string
    {
        return static::url('espace.notifications.index');
    }

    public static function unreadNotifications(User $user): int
    {
        try {
            return $user->unreadNotifications()->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Barre latérale de l'administration v2 : les groupes de l'espace réservés à la
     * rédaction/gestion, plus les entrées historiques (articles par statut, compte).
     *
     * @return array<int, array{title:?string,items:array}>
     */
    public static function admin(User $user): array
    {
        $current = request()->url();
        $item = fn (string $key, string $label, string $url) => ['key' => $key, 'label' => __($label), 'url' => $url, 'active' => $current === $url];

        $groups = [[
            'title' => __('Articles'),
            'items' => [
                $item('pending', 'Articles en attente', route('admin.articles.list', 'SUBMITTED')),
                $item('drafts', 'Brouillons', route('admin.articles.list')),
                $item('published', 'Articles publiés', route('admin.articles.list', 'PUBLISHED')),
            ],
        ]];

        foreach (static::espace($user) as $group) {
            if (in_array($group['group'] ?? null, ['Contenus', 'Gestion'], true)) {
                $groups[] = $group;
            }
        }

        $account = [];
        if ($espace = static::url('espace.dashboard')) {
            $account[] = $item('espace', 'Mon espace', $espace);
        }
        $account[] = $item('account', 'Paramètres du compte', route('admin.account.settings'));
        $account[] = ['key' => 'logout', 'label' => __('Déconnexion'), 'url' => route('logout'), 'active' => false];
        $groups[] = ['title' => __('Compte'), 'items' => $account];

        return $groups;
    }

    private static function build(array $entries): array
    {
        $out = [];
        foreach ($entries as [$key, $label, $route, $fallback, $patterns]) {
            if ($url = static::url($route, $fallback)) {
                $out[] = ['key' => $key, 'label' => __($label), 'url' => $url, 'active' => request()->routeIs(...$patterns)];
            }
        }

        return $out;
    }
}
