<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/** Refonte C (#49) : page Contact et envoi du formulaire. */
class ContactWebController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const DECAY_SECONDS = 3600;

    public function show()
    {
        return view('v2.pages.web.contact.show');
    }

    public function send(Request $request)
    {
        // Limitation de débit par adresse IP (clé hachée : l'IP n'est ni stockée ni journalisée).
        $key = 'contact-form:'.ContactMessage::hashIp($request->ip());
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return back()->withInput()->withErrors([
                'rate' => 'Vous avez envoyé trop de messages. Réessayez dans '.ceil(RateLimiter::availableIn($key) / 60).' minute(s).',
            ]);
        }
        RateLimiter::hit($key, self::DECAY_SECONDS);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'subject' => ['required', 'string', 'max:190'],
            'message' => ['required', 'string', 'max:5000'],
            'consent' => ['accepted'],
        ], [
            'name.required' => __('Indiquez votre nom.'),
            'email.required' => __('Indiquez votre adresse électronique.'),
            'email.email' => __('Cette adresse électronique n\'est pas valide.'),
            'subject.required' => __('Indiquez le sujet de votre message.'),
            'message.required' => __('Écrivez votre message.'),
            'message.max' => __('Le message ne doit pas dépasser 5 000 caractères.'),
            'consent.accepted' => __('Vous devez accepter l\'enregistrement de votre message pour l\'envoyer.'),
        ]);

        // Champ piège : un robot le remplit, un humain ne le voit pas. Réponse identique, rien n'est enregistré.
        if (filled($request->input('website'))) {
            return redirect()->route('v2.contact.show')->with('success', $this->confirmation());
        }

        $message = ContactMessage::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'ip_hash' => ContactMessage::hashIp($request->ip()),
        ]);

        $to = tinga_setting('journal.email');
        if ($to) {
            try {
                Mail::to($to)->locale('fr')->send(new ContactMessageReceived($message));
            } catch (\Throwable $e) {
                // Le message est déjà enregistré : l'échec d'envoi est journalisé sans bloquer le visiteur.
                Log::error('Contact : échec de l\'envoi du courriel à la revue (message #'.$message->id.') : '.$e->getMessage());
            }
        }

        return redirect()->route('v2.contact.show')->with('success', $this->confirmation());
    }

    private function confirmation(): string
    {
        return 'Merci, votre message a bien été envoyé. La rédaction vous répondra à l\'adresse indiquée.';
    }
}
