# Mot de passe oublié : configuration e-mail

Le lien de réinitialisation est envoyé par la notification Laravel standard (`Password::sendResetLink`). Le lien généré est de la forme `/reset-password/{jeton}?email={adresse}` et expire après `auth.passwords.users.expire` minutes (60 par défaut, une demande par minute et par adresse).

## Cause de l'échec constaté (#30)

Le code de réinitialisation fonctionne (vérifié par tests avec un transport `array`). L'échec venait de l'envoi de l'e-mail : le jeton est écrit en base **avant** l'envoi ; si le transport SMTP est absent ou injoignable, une exception est levée, puis avalée par le contrôleur. Les demandes suivantes recevaient alors une réponse 422 à cause de la limitation (throttle) du jeton déjà créé.

Désormais : l'exception est journalisée (`storage/logs/laravel.log`), le jeton est supprimé pour permettre une nouvelle tentative, et l'utilisateur reçoit toujours la même réponse neutre.

## À configurer sur le serveur de production

Dans le `.env` de production (valeurs fournies par le prestataire d'e-mail, non versionnées) :

- `MAIL_MAILER` (par exemple `smtp`) ; la valeur `log` ou `array` n'envoie rien.
- `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`
- `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` (adresse expéditrice autorisée par le fournisseur)
- `APP_URL` : sert à construire le lien envoyé.

Les valeurs par défaut de `.env.example` (`mailpit:1025`) ne fonctionnent pas en production. Après modification : `php artisan config:clear` puis, en cas d'échec, consulter `storage/logs/laravel.log`.
