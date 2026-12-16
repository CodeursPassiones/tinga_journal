# Notifications et rappels (refonte H, #54)

## Fonctionnement

- Point d'entrée unique : `App\Support\EditorialMailer::notify(<événement>, $submission, $contexte)` (circuit éditorial) qui
  passe par `App\Support\Notifier::send()`. Chaque appel crée une ligne dans la table `notifications` (cloche et
  `espace.notifications.index`) puis envoie un courriel selon les préférences du destinataire.
- Un échec (base ou courriel) est journalisé (`report()`), jamais bloquant. Si `QUEUE_CONNECTION` n'est pas `sync`, les
  courriels sont mis en file d'attente (il faut alors un worker : `php artisan queue:work`) ; sinon l'envoi est synchrone.
- Préférences : « Mon compte » > Notifications, colonne `users.notification_preferences` (JSON `{catégorie: "email"|"app"}`).
  Les catégories `decisions` et `invitations` restent toujours envoyées par courriel.
- Double aveugle : les textes destinés à un évaluateur ne contiennent que le matricule et le titre ; ceux destinés à
  l'auteur ne nomment jamais un évaluateur. Seule la rédaction voit les deux identités.

## Rappels automatiques

`php artisan tinga:rappels [--dry-run]` (planifiée chaque jour à 7 h dans `app/Console/Kernel.php`) :

- évaluations : rappel à J-7, à J-1, puis « en retard » (évaluateur et rédaction) ;
- révisions attendues : J-7 et J-1 pour l'auteur ;
- dossiers au-delà de l'objectif (`TINGA_STAGE_DAYS`, 30 jours) : un résumé par semaine à la rédaction.

La commande est idempotente : un rappel n'est jamais renvoyé pour la même échéance. `--dry-run` liste ce qui serait
envoyé sans rien créer. À essayer en premier : `php artisan tinga:rappels --dry-run`.

## Activer le cron en production

Laravel exécute ses tâches planifiées via une seule entrée cron, appelée **chaque minute** par l'utilisateur du site :

```
* * * * * cd /chemin/du/site && php artisan schedule:run >> /dev/null 2>&1
```

Vérifier : `php artisan schedule:list` doit afficher `tinga:rappels` (tous les jours à 07:00). Le fuseau horaire est
celui de `APP_TIMEZONE` / `config/app.php`. Aucune migration destructive n'est impliquée ; la migration de ce lot ajoute
seulement la colonne `users.notification_preferences` (nullable).
