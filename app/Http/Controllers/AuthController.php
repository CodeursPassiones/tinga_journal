<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Design;
use App\Support\PasswordRules;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login()
    {
        return view(tg_view('pages.auth.login.index'));
    }

    public function logUser(Request $request)
    {
        try {
            $attributes = request()->validate([
                'email' => 'required|email',
                'password' => 'required',
            ]);
            $user = User::where('email', '=', $request->input('email'))->first();
            if ($user) {
                // Design v2 : chaque rôle a son espace. Sinon, comportement historique (admin seulement).
                $v2 = Design::enabled();
                $allowed = $v2 ? $user->hasAnyRole(User::ESPACE_ROLES) : $user->hasRole('admin');
                if (! $allowed) {
                    return response()->json(['ok' => false, 'message' => "Vous n'avez pas le droit de vous connecter"]);
                }
            }
            if (Auth::attempt($attributes, $request->input('remember'))) {
                // Comptes suspendus, invités ou en attente de vérification d'e-mail : pas de connexion.
                // (Contrôlé après le mot de passe pour ne rien révéler à qui ne le connaît pas.)
                $blocked = $this->blockedMessage(Auth::user());
                if ($blocked !== null) {
                    Auth::logout();
                    session()->invalidate();
                    session()->regenerateToken();

                    return response()->json(['ok' => false, 'message' => $blocked]);
                }
                session()->regenerate();

                $response = ['ok' => true, 'message' => 'Vous êtes connecté.'];
                if (Design::enabled()) {
                    // admin/manager : l'espace (lien vers l'administration dans le bandeau) ; les autres : /espace.
                    $response['redirect'] = route('espace.dashboard');
                    // Retour à la page d'origine après une session expirée (419) : chemin du site uniquement.
                    $intended = session()->pull('url.intended');
                    if (is_string($intended) && str_starts_with($intended, url('/').'/') && ! str_starts_with(substr($intended, strlen(url('/'))), '//')) {
                        $response['redirect'] = $intended;
                    }
                }

                return response()->json($response);
            } else {
                // return back()->withErrors(['email' => '']);

                return response()->json(['ok' => false, 'message' => 'Adresse e-mail ou mot de passe invalide.']);
            }
        } catch (\Exception $e) {
            // return response()->json(['ok' => false, 'message' => $e->getMessage()]);

            return response()->json(['ok' => false, 'message' => 'Une erreur s\'est produite. Veuillez réessayer.']);
        }
    }

    private function blockedMessage(User $user): ?string
    {
        return match ($user->status) {
            User::STATUS_SUSPENDED => 'Votre compte est suspendu. Contactez la rédaction pour le réactiver.',
            User::STATUS_PENDING => 'Confirmez d\'abord votre adresse électronique grâce au lien reçu par courriel.',
            User::STATUS_INVITED => 'Vous devez d\'abord accepter votre invitation grâce au lien reçu par courriel.',
            default => null,
        };
    }

    public function logout()
    {
        try {
            Auth::logout();

            return back()->with(['success' => 'Vous êtes déconnecté.']);
        } catch (\Exception $e) {
            // Gérez l'erreur ici, vous pouvez la logger ou retourner une réponse adaptée à l'erreur.
            return back()->with(['error' => 'Une erreur s\'est produite. Veuillez réessayer.']);

            // return back()->with(['error' => $e->getMessage()]);
        }
    }

    public function forgotPasswordFormGet()
    {
        return view(tg_view('pages.auth.password-forgot.index'));
    }

    public function sendEmail(Request $request)
    {
        try {
            $request->validate(['email' => 'required|email']);
        } catch (ValidationException $e) {
            return response()->json(['ok' => false, 'message' => $e->validator->errors()->first('email')]);
        }

        // Réponse volontairement identique que l'adresse existe ou non (ou que l'envoi échoue),
        // pour ne pas révéler les comptes existants.
        $neutral = response()->json([
            'message' => 'Si cette adresse correspond à un compte, un lien de réinitialisation vient d\'être envoyé par e-mail. Il expire dans '.config('auth.passwords.users.expire').' minutes.',
            'ok' => true,
        ]);

        try {
            Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            // Typiquement : transport d'e-mail (MAIL_*) non configuré ou injoignable.
            report($e); // journalisé (niveau error) par le gestionnaire d'exceptions

            // Le jeton a été créé avant l'envoi : on le supprime, sinon la limitation
            // (throttle) bloquerait toute nouvelle tentative pendant une minute.
            DB::table(config('auth.passwords.users.table'))->where('email', $request->input('email'))->delete();
        }

        return $neutral;
    }

    public function resetPass($token)
    {
        return view(tg_view('pages.auth.reset-password.index'), [
            'token' => $token,
            'email' => (string) request()->query('email', ''),
        ]);
    }

    public function changePassword(Request $request)
    {
        try {
            $request->validate([
                'token' => 'required',
                'email' => 'required|email',
                'password' => ['required', 'confirmed', PasswordRule::defaults()],
            ], PasswordRules::messages());

            $status = Password::reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function ($user, $password) {
                    $user->forceFill([
                        'password' => Hash::make($password),
                    ])->setRememberToken(Str::random(60));

                    $user->save();
                    session()->regenerate();

                    event(new PasswordReset($user));
                    Auth::logoutOtherDevices($password);
                }
            );

            if ($status === Password::PASSWORD_RESET) {
                return response()->json([
                    'message' => 'Votre mot de passe a été mis à jour avec succès.',
                    'ok' => true,
                    'redirect' => route('password.changed'),
                ]);
            }

            return response()->json(['message' => 'Ce lien de réinitialisation est invalide ou a expiré. Veuillez refaire une demande.', 'ok' => false]);
        } catch (ValidationException $e) {
            return response()->json(['ok' => false, 'message' => $e->validator->errors()->first()]);
        } catch (\Exception $e) {
            report($e);

            return response()->json(['ok' => false, 'message' => 'Une erreur s\'est produite. Veuillez réessayer.']);
        }
    }

    public function passwordChanged()
    {
        return view(tg_view('pages.auth.password-changed.index'));
    }
}
