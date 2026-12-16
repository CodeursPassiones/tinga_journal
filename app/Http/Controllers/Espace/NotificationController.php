<?php

namespace App\Http\Controllers\Espace;

use App\Http\Controllers\Controller;
use App\Support\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/** Refonte H (#54) : centre de notifications de l'espace et préférences d'envoi par courriel. */
class NotificationController extends Controller
{
    private const FILTERS = ['toutes', 'non-lues', 'lues'];

    public function index(Request $request)
    {
        $user = $request->user();
        $filter = in_array($request->query('filtre'), self::FILTERS, true) ? $request->query('filtre') : 'toutes';

        $query = $user->notifications()->latest();
        if ($filter === 'non-lues') {
            $query->whereNull('read_at');
        } elseif ($filter === 'lues') {
            $query->whereNotNull('read_at');
        }

        return view('v2.pages.espace.notifications.index', [
            'notifications' => $query->paginate(15)->withQueryString(),
            'filter' => $filter,
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route('espace.notifications.index', $request->only('filtre'))->with('success', __('Toutes les notifications sont marquées comme lues.'));
    }

    /** Marque la notification comme lue puis mène à la page concernée. */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $item = DatabaseNotification::findOrFail($notification);
        abort_unless($item->notifiable_type === $request->user()->getMorphClass() && (int) $item->notifiable_id === $request->user()->id, 403);

        $item->markAsRead();
        $url = $item->data['url'] ?? null;
        // Chemin relatif du site uniquement (jamais de redirection vers un autre domaine).
        $safe = is_string($url) && str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! str_contains($url, '\\');

        return redirect($safe ? $url : route('espace.notifications.index'));
    }

    public function preferences(Request $request): RedirectResponse
    {
        $user = $request->user();
        $prefs = [];
        foreach (Notifier::categoriesFor($user) as $key => $category) {
            // Les catégories obligatoires restent toujours envoyées par courriel.
            $prefs[$key] = $category['mandatory'] ? 'email' : ($request->input('prefs.'.$key) === 'app' ? 'app' : 'email');
        }
        // On conserve les choix d'une catégorie masquée par un changement de rôle.
        $user->forceFill(['notification_preferences' => array_merge($user->notification_preferences ?? [], $prefs)])->save();

        return redirect()->route('espace.account')->with('success', __('Vos préférences de notification sont enregistrées.'));
    }
}
