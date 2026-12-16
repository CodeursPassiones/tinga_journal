<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ArticleUser;
use App\Models\Article;
use App\Models\User;
use App\Support\AccountInvitations;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Refonte E (#51) : utilisateurs et rôles (rédaction en chef seulement, `role:admin` au niveau des routes). */
class UserRoleAdminController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'role' => ['nullable', Rule::in(array_keys(User::ROLE_LABELS))],
            'status' => ['nullable', Rule::in(array_keys(User::STATUSES))],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = User::with('roles')->orderBy('lastname')->orderBy('firstname');
        if (! empty($filters['role'])) {
            $query->role($filters['role']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['q'])) {
            $like = '%'.mb_strtolower(str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters['q'])).'%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('lower(firstname) like ?', [$like])
                    ->orWhereRaw('lower(lastname) like ?', [$like])
                    ->orWhereRaw('lower(email) like ?', [$like])
                    ->orWhereRaw('lower(institution) like ?', [$like]);
            });
        }

        return view('v2.pages.admin.users-roles.index', [
            'users' => $query->paginate(15)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        return view('v2.pages.admin.users-roles.create');
    }

    /** Invitation d'un nouvel utilisateur (ou nouvel envoi à un invité existant). */
    public function invite(Request $request)
    {
        $data = $request->validate([
            'firstname' => ['required', 'string', 'max:100'],
            'lastname' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'role' => ['required', Rule::in(AccountInvitations::ROLES)],
        ], [
            'firstname.required' => 'Indiquez le prénom.',
            'lastname.required' => 'Indiquez le nom.',
            'email.required' => 'Indiquez l\'adresse électronique.',
            'email.email' => 'Cette adresse électronique n\'est pas valide.',
            'role.required' => 'Choisissez un rôle.',
            'role.in' => 'Rôle non valide.',
        ]);
        $email = mb_strtolower(trim($data['email']));

        $existing = User::whereRaw('lower(email) = ?', [$email])->first();
        if ($existing && $existing->status !== User::STATUS_INVITED) {
            return back()->withInput()->withErrors(['email' => 'Un compte existe déjà avec cette adresse. Attribuez-lui un rôle depuis sa fiche.']);
        }

        $user = $existing ?? new User();
        $user->fill([
            'firstname' => trim($data['firstname']),
            'lastname' => trim($data['lastname']),
            'email' => $email,
        ]);
        if (! $existing) {
            // Mot de passe aléatoire inutilisable : l'invité choisira le sien via le lien signé.
            $user->password = bin2hex(random_bytes(24));
        }
        $user->save();
        $user->syncRoles([$data['role']]);

        $sent = AccountInvitations::send($user->fresh('roles'));

        return redirect()->route('admin.users-roles.show', $user)->with(
            $sent ? 'success' : 'warning',
            $sent ? 'Invitation envoyée à '.$email.'.' : 'Le compte est créé mais l\'envoi du courriel a échoué. Utilisez « Renvoyer l\'invitation » une fois la messagerie rétablie.'
        );
    }

    public function show(User $user)
    {
        $user->load('roles');

        return view('v2.pages.admin.users-roles.show', [
            'user' => $user,
            'articleCount' => Article::where('user_id', $user->id)->count() + ArticleUser::where('user_id', $user->id)->count(),
            'submissionCount' => $user->submissions()->count(),
            'canDelete' => $this->deletionBlocker($user) === null,
        ]);
    }

    public function roles(Request $request, User $user)
    {
        $data = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::in(array_keys(User::ROLE_LABELS))],
        ], ['roles.required' => 'Un utilisateur doit avoir au moins un rôle.', 'roles.min' => 'Un utilisateur doit avoir au moins un rôle.']);

        if ($user->hasRole('admin') && ! in_array('admin', $data['roles'], true)) {
            if ($user->is($request->user())) {
                return back()->withErrors(['roles' => 'Vous ne pouvez pas vous retirer votre propre rôle de rédaction en chef.']);
            }
            if ($this->isLastAdmin($user)) {
                return back()->withErrors(['roles' => 'Il doit rester au moins un administrateur actif.']);
            }
        }

        $user->syncRoles($data['roles']);

        return back()->with('success', 'Rôles mis à jour.');
    }

    public function suspend(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['status' => 'Vous ne pouvez pas suspendre votre propre compte.']);
        }
        if ($this->isLastAdmin($user)) {
            return back()->withErrors(['status' => 'Il doit rester au moins un administrateur actif.']);
        }
        $user->forceFill(['status' => User::STATUS_SUSPENDED])->save();

        return back()->with('success', 'Le compte est suspendu : son titulaire ne peut plus se connecter.');
    }

    public function reactivate(User $user)
    {
        if (! $user->isSuspended()) {
            return back();
        }
        $user->forceFill(['status' => User::STATUS_ACTIVE])->save();

        return back()->with('success', 'Le compte est réactivé.');
    }

    public function reinvite(User $user)
    {
        if ($user->status !== User::STATUS_INVITED) {
            return back()->withErrors(['status' => 'Seul un compte invité (non encore activé) peut être réinvité.']);
        }
        $sent = AccountInvitations::send($user->load('roles'));

        return back()->with(
            $sent ? 'success' : 'warning',
            $sent ? 'Invitation renvoyée. Les liens précédents ne sont plus valables.' : 'L\'envoi du courriel a échoué. Réessayez plus tard.'
        );
    }

    /** Suppression physique : jamais pour un compte lié à des articles, soumissions ou évaluations. */
    public function destroy(Request $request, User $user)
    {
        if ($reason = $this->deletionBlocker($user, $request->user())) {
            return back()->withErrors(['status' => $reason]);
        }
        $user->delete();

        return redirect()->route('admin.users-roles.index')->with('success', 'L\'utilisateur est supprimé.');
    }

    private function deletionBlocker(User $user, ?User $actor = null): ?string
    {
        $actor ??= auth()->user();
        if ($actor && $user->is($actor)) {
            return 'Vous ne pouvez pas supprimer votre propre compte.';
        }
        if (Article::where('user_id', $user->id)->exists() || ArticleUser::where('user_id', $user->id)->exists()
            || $user->submissions()->exists() || $user->reviewAssignments()->exists()) {
            return 'Ce compte est lié à des articles, soumissions ou évaluations : il ne peut pas être supprimé. Suspendez-le plutôt.';
        }
        if ($this->isLastAdmin($user)) {
            return 'Il doit rester au moins un administrateur actif.';
        }

        return null;
    }

    /** Cet utilisateur est-il le seul administrateur actif ? */
    private function isLastAdmin(User $user): bool
    {
        if (! $user->hasRole('admin') || $user->status !== User::STATUS_ACTIVE) {
            return false;
        }

        return User::role('admin')->where('status', User::STATUS_ACTIVE)->where('id', '!=', $user->id)->doesntExist();
    }
}
