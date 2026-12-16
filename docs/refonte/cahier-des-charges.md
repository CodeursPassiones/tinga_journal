# Refonte Tɩ́ɩ́ŋá — cahier des charges (issue #17, suivi #9)

Décision du porteur du projet (15/12/2026) : **refonte totale**. Toutes les fonctions des maquettes sont livrées avec le nouveau design.

Maquettes de référence (Claude Design) : `site-public.dc.html` et `admin.dc.html` (artifact https://claude.ai/artifact/DtjsaSHmvfNZkNMxPrCMsR). Les écrans y sont des blocs `sc-if` pilotés par `state.route` (public) et `state.section`/`state.role` (espace). Les données de démonstration et les toasts de la maquette ne sont pas des spécifications.

## 0. Règles non négociables

- `CLAUDE.md` et `docs/protection-donnees.md` s'appliquent : **migrations uniquement additives** (nouvelles tables, colonnes `nullable` ou avec défaut). Jamais de `change()`, `dropColumn`, `renameColumn`, ni de modification de l'enum `articles.status`/`articles.state`. `articles.issue_id` reste non nul : une soumission n'est donc **pas** une ligne `articles` (voir §3).
- Données de référence (rôles, permissions) créées par **migration idempotente** (`firstOrCreate`), jamais par seeder (les seeders refusent la prod).
- Tout l'écran nouveau est en design v2 (`resources/views/v2/...`, CSS `--tg-*` sous `.tg-v2`). Les nouvelles pages n'ont pas d'équivalent v1 : leurs routes répondent **404 quand `config('tinga.design_v2')` est faux** (middleware `design.v2`), pour ne rien changer au site actuel tant que le flag est coupé.
- Pas de CDN, pas de téléchargement de polices. Nouveau paquet Composer seulement si indispensable et officiel (ex. `symfony/html-sanitizer` pour le corps riche), signalé dans la PR.
- Fichiers privés (manuscrits, rapports, versions révisées) sur le disque `local` hors `public/`, servis par un contrôleur qui vérifie les droits. Fichiers publics (couvertures, visuels, PDF publiés) sur le disque `public`.
- Tests PHPUnit pour chaque fonction (SQLite en mémoire), dans les deux états du flag quand c'est pertinent. Formulaires accessibles (labels, erreurs liées, focus). Tout le texte en français ; prévoir les clés de traduction (`__()`) pour la version anglaise (§11).

## 1. Rôles (Spatie)

| Rôle | Nom technique | Droits |
|---|---|---|
| Rédaction en chef | `admin` (existant) | tout, dont la décision éditoriale |
| Gestion | `manager` (nouveau) | soumissions, numéros, contenus (actualités, événements, appels), pas la décision finale ni les rôles |
| Évaluateur | `reviewer` (nouveau) | ses dossiers assignés, rapports |
| Auteur | `author` (existant) | ses soumissions, son compte |

Un utilisateur peut cumuler des rôles. La connexion `/login` n'est plus réservée à `admin` : chaque rôle arrive sur son espace (`/espace`). L'administration actuelle (`/admin/...`) reste accessible à `admin` et `manager`. Le sélecteur « Voir en tant que » de la maquette n'est **pas** livré.

## 2. Arbitrages des incohérences de la maquette

- Matricules : les articles existants **gardent** le leur. Une soumission reçoit `TINGA-AAAA-NNNN` (année de dépôt, séquence annuelle sur 4 chiffres). L'article publié affiche ce matricule s'il vient d'une soumission, sinon l'ancien.
- Étapes du circuit : `received` (Reçue), `in_review` (En évaluation), `revisions` (Révisions demandées), `accepted` (Acceptée), `rejected` (Refusée), `published` (Publiée), `withdrawn` (Retirée). La barre de progression auteur affiche Reçue → Évaluation → Révisions → Décision → Publiée. Transitions autorisées seulement dans l'ordre logique (pas de Reçue → Publiée directe).
- Délai cible : 30 jours par étape (configurable `tinga.workflow.stage_days`) ; ambre au-delà de la moitié, rouge au-delà.
- Disciplines : la table `disciplines` existante fait foi (plus de listes codées en dur). Lever la limite `max:20` à `max:100` (validation seulement).
- Langues d'article : Français, Anglais, Allemand (liste configurable).
- Types de numéro : périodique, spécial, actes de colloque, ouvrage collectif.
- Catégories d'actualité : Parution, Appel, Institutionnel, Événement (toutes filtrables).
- Dépôt de manuscrit : `.docx` ou `.odt`, 20 Mo. PDF du numéro complet : 60 Mo. Pièces jointes d'événement : PDF 10 Mo.
- DOI : préfixe configurable `TINGA_DOI_PREFIX` (vide par défaut ⇒ aucun DOI généré). Format article `{prefix}.{année}.v{vol}.n{num}.{ordre sur 2 chiffres}`, numéro `{prefix}.v{vol}.n{num}`. Générés à la publication du numéro, jamais écrasés s'ils existent. L'enregistrement auprès de l'agence (DataCite/Zenodo/Crossref) n'est pas automatisé : colonne `doi_registered_at` nullable et export des métadonnées (DataCite XML ou CSV) pour dépôt manuel.
- Déclarations de soumission : les 3 de la maquette + conflits d'intérêts (texte, facultatif) + financements (texte, facultatif) + acceptation des CGU/politique de confidentialité (case obligatoire, pages publiques à créer).
- Charte graphique : la page `_design/charte` reste non publique.
- Contact événement : champ libre par événement, défaut = courriel de la revue.

## 3. Modèle de données (nouvelles tables / colonnes, toutes additives)

- `users` + : `orcid`, `institution`, `bio` (text), `status` (`active`/`invited`, défaut `active`), `invited_at`, `accepted_terms_at`, `locale`. (Vérifier les colonnes existantes avant d'ajouter.)
- `calls` (appels à contributions) : titre, slug, résumé, texte (riche), thème, date limite, `issue_id` visé (nullable), PDF (nullable), statut (brouillon/publié/clos), dates.
- `news` (actualités) : titre, slug, catégorie, extrait, corps (riche), image + crédit (nullable), statut, `published_at`, auteur.
- `events` : titre, slug, type, description (riche), note de publication, visuel + crédit, `starts_at`, `ends_at`, horaires, lieu, entrée, contact, lien d'inscription, statut (brouillon/publié). `event_speakers` (nom, institution, rôle, ordre). `event_attachments` (libellé, fichier, taille, ordre).
- `contact_messages` : nom, courriel, sujet, message, IP hachée, `read_at`, `handled_at`.
- `committees`/`committee_members` (rédaction, gestion, scientifique et de lecture : nom, titre, fonction, institution, ordre). `documents` (libellé, catégorie : guide APA, modèle, grille, charte…, fichier, ordre). `journal_settings` (clé/valeur : présentation, ligne éditoriale, adresse, téléphones, courriel, éditeur, langues, éthique).
- `issues` + : `type`, `director`, `cover_path`, `full_pdf_path`, `full_pdf_size`, `doi`, `status` (brouillon/publié, défaut publié pour l'existant), `published_label` (ex. « Décembre 2025 »), `description` si absent. `volumes` + : `cover_path`.
- `articles` + : `title_en`, `language`, `pages`, `received_at`, `accepted_at`, `submission_id` (nullable), `order_in_issue`, `doi_registered_at`, `body` (riche, si `content` ne convient pas). `article_users` + : `order`, `affiliation`.
- `submissions` : matricule unique, `user_id` (auteur correspondant), `call_id`, `discipline_id`, `language`, titre, `title_en`, résumé, `abstract_en`, mots-clés, co-auteurs (JSON : nom, institution, courriel), déclarations (JSON + horodatage), `stage`, `stage_changed_at`, `submitted_at`, `revision_due_at`, `decision`, `decided_at`, `article_id` (nullable, à la publication).
- `submission_files` : type (manuscrit, révision, lettre, rapport…), version, chemin privé, nom d'origine, taille, `uploaded_by`.
- `submission_events` (historique) : type, texte, `user_id`, données JSON.
- `review_assignments` : `submission_id`, `reviewer_id`, statut (invité, accepté, décliné, en attente, relancé, rendu), `due_at`, `reminded_at`. `reviews` : `assignment_id`, verdict (favorable, favorable sous réserve, révisions mineures, révisions majeures, défavorable), note /20, grille JSON (pertinence, méthode, apport, forme), commentaire à l'auteur, commentaire confidentiel à la rédaction, fichier (nullable), `submitted_at`.
- `submission_messages` : `submission_id`, `user_id`, texte, `read_at`.
- `notifications` (table Laravel standard).

## 4. Site public (design v2)

En-tête : lien « English » (§11), « Connexion » / nom + « Mon espace » si connecté, recherche, menu : Accueil, La revue, Numéros, Auteurs, Événements, Actualités, Contact, bouton « Soumettre un article ». Pied de page : colonnes La revue / Accès (Espace éditorial, Flux RSS des actualités), crédits photos.

- **Accueil** : bandeau (numéro en cours = dernier numéro publié, bouton Soumettre), colonne gauche (numéros par année, À propos, Instructions), centre (numéro en cours avec couverture, articles récents), droite (appel à contributions ouvert le plus proche de sa date limite, fiche de la revue depuis `journal_settings`, contact).
- **Numéros / Publications** : recherche par titre, filtres type (cases avec compteur), langue, année ; tri (récentes, anciennes, par type) ; cartes (couverture, badge type, « V2 · N° 1 », titre, date · nb d'articles · langues) ; état vide avec réinitialisation ; pagination.
- **Page d'un numéro** : couverture, type, titre, description, bouton PDF complet (taille), DOI ; sommaire groupé par discipline (ordre, titre, auteurs, pages, PDF) ; métadonnées (type, volume/numéro, parution, directeur, nb d'articles, ISSN, DOI).
- **Page d'un article** : discipline, « Article de recherche · Reçu le · Accepté le », titre FR + EN, auteurs (affiliation, lien ORCID), résumé, abstract, mots-clés, « Comment citer » (APA, bouton Copier), PDF, DOI, « Publié dans », pages, langue, matricule, export BibTeX / RIS / lien. Ne plus afficher les e-mails des auteurs (décision de protection des données).
- **Événements** : onglets À venir / Passés ; cartes (bloc date, type, titre, lieu et dates, intervenants) ; **détail** (visuel, type + à venir/passé, description, note de publication, intervenants, pièces jointes, informations pratiques, contact, lien d'inscription).
- **Actualités** : filtres par catégorie ; liste (date, étiquette, titre, extrait) ; **détail** (étiquette, titre, date et auteur, corps, image, lien vers le numéro ou l'appel lié) ; flux RSS `/actualites/rss`.
- **Appels à contributions** : liste (ouverts, clos) et détail (thème, texte, date limite, numéro visé, PDF, bouton « Soumettre pour cet appel » qui pré-remplit l'appel dans l'assistant).
- **La revue (À propos)** : présentation, ligne éditoriale, comités (depuis `committee_members`), ISSN et préfixe DOI.
- **Auteurs / Instructions** : 4 cartes (normes APA, instructions aux auteurs, aux rapporteurs, charte éthique) avec leurs documents téléchargeables (`documents`), lien Soumettre. Les pages de normes existantes restent accessibles.
- **Soumettre un article** (page explicative) : 3 étapes, encadré Espace auteur (se connecter / créer un compte), appel en cours.
- **Contact** : coordonnées, formulaire (nom, courriel, sujet, message obligatoires, consentement, champ piège anti-robot, limitation de débit), enregistrement en base + e-mail à la revue, message de confirmation.
- **Pages légales** : conditions d'utilisation, politique de confidentialité (texte modifiable en administration).

## 5. Comptes et espace auteur

- **Inscription** (`/inscription`) : prénom, nom, courriel, institution, ORCID (format vérifié, facultatif), mot de passe + confirmation, acceptation des CGU ; rôle `author` ; vérification de l'adresse e-mail ; limitation de débit.
- Connexion commune ; mot de passe oublié existant.
- **Mon compte** : prénom, nom, courriel, institution, ORCID, notice biographique ; changement de mot de passe (mot de passe actuel exigé).
- **Utilisateurs & rôles** (admin) : liste (nom, courriel, rôles, statut), filtres, ajout par **invitation** (e-mail avec lien pour définir le mot de passe, statut « Invité » jusqu'à acceptation), modification des rôles, désactivation. Seul `admin` gère les rôles.

## 6. Soumission en ligne (auteur)

- **Assistant en 4 étapes** (brouillon enregistré à chaque étape) : 1) Article : appel visé (ou varia), titre, titre EN, discipline, langue, co-auteurs (répétable : nom, institution, courriel), résumé FR, abstract EN, mots-clés (≤ 5) ; 2) Manuscrit anonymisé (.docx/.odt, 20 Mo) + lettre d'accompagnement facultative (PDF) ; 3) Déclarations (§2) ; 4) Vérification et envoi.
- À l'envoi : matricule, étape `received`, historique, e-mail d'accusé de réception à l'auteur, notification à la rédaction.
- **Mes soumissions** : matricule, titre (alerte « Action attendue » si révisions), étape, dernière mise à jour, Suivre.
- **Détail** : barre d'étapes, bandeau révisions (date limite, dépôt de la version révisée), avis anonymisés des rapporteurs (verdict + commentaire à l'auteur), fil de messages avec la rédaction, historique, fichiers déposés. L'auteur peut retirer une soumission non encore évaluée.

## 7. Circuit éditorial (rédaction, gestion, évaluateurs)

- **Tableau de bord** : tuiles calculées (nouvelles soumissions, en évaluation, en retard, prêtes à publier), « Ma file d'attente » (actions à faire selon le rôle), activité récente (historique).
- **Circuit** : onglets par étape avec compteurs, filtre discipline, compteur de retards, table (matricule, titre et auteur, discipline, étape, depuis N jours en couleur, changement d'étape contrôlé, Ouvrir).
- **Dossier** : en-tête, barre d'étapes, résumé, mots-clés, fichiers (toutes versions), journal éditorial, rapporteurs (assigner parmi les `reviewer`, échéance, relancer, statut, note), décision éditoriale réservée à `admin` (Accepter, Demander des révisions avec date limite et message, Refuser avec message) ⇒ e-mail à l'auteur. Messages avec l'auteur.
- **Espace évaluateur** : dossiers assignés (accepter/décliner l'invitation), consultation du manuscrit anonymisé, formulaire de rapport (grille 4 critères, note /20, verdict, commentaire à l'auteur, commentaire confidentiel, fichier facultatif). Double aveugle : l'auteur ne voit jamais l'identité des rapporteurs, l'évaluateur ne voit pas l'identité de l'auteur.
- **Passage en article** : une soumission acceptée peut être transformée en article (brouillon `DRAFT` dans un numéro choisi), en copiant métadonnées et auteurs (création des comptes co-auteurs si besoin, sans mot de passe utilisable) ; lien `articles.submission_id`.

## 8. Éditeur d'article et numéros (administration v2)

- **Articles** : liste filtrable par statut (Tous, Publié, En relecture = `IN_REVIEW`, Brouillon = `DRAFT`, Archivé = `ARCHIVED`), compteur, « Nouvel article ». Correspondance d'affichage sur l'enum existant, sans le modifier.
- **Éditeur d'article** : titre, titre EN, résumé, abstract, corps riche (gras, italique, souligné, intertitres, citation, liste, lien ; HTML nettoyé côté serveur par liste blanche), discipline, langue, mots-clés, auteurs ordonnés (affiliation, ORCID), pages, dates de réception/acceptation, DOI (lecture seule si généré), PDF, statut ; aperçu public ; enregistrement (et sauvegarde automatique de brouillon). Les onglets actuels (métadonnées, fichiers, auteurs) restent fonctionnels.
- **Créer / modifier un numéro** : type, volume, numéro, parution, directeur, description, articles acceptés à rattacher (ordre), PDF complet (60 Mo, remplacer/retirer), couverture 3:4, DOI ; « Enregistrer comme brouillon » ou « Publier le numéro » (publie les articles rattachés, génère les DOI manquants si le préfixe est configuré, notifie les auteurs).
- **Volumes** : couverture, modale « Numéros du volume » (n°, titre, DOI, statut).
- **Disciplines** : nombre d'articles par discipline.
- **Contenus** : Actualités, Événements, Appels à contributions, Comités, Documents, Paramètres de la revue, Messages de contact (boîte de réception : lu/traité).

## 9. Notifications

- Table `notifications` + e-mail. Cloche dans l'espace (compteur non lus, liste déroulante, « Tout marquer comme lu », page de toutes les notifications).
- Déclencheurs : soumission reçue (auteur + rédaction), changement d'étape et décision (auteur), révisions déposées (rédaction), invitation et relance de rapporteur (évaluateur), rapport rendu (rédaction), nouveau message (destinataire), numéro publié (auteurs), message de contact (rédaction), invitation de compte.
- E-mails en file d'attente si une queue est configurée, sinon envoi synchrone ; un échec d'envoi est journalisé et ne bloque pas l'action.

## 10. Ordre de livraison

0. (#46) Fondations : ce document, middleware `design.v2`, rôles `manager`/`reviewer` (migration), colonnes communes, coque de l'espace (`/espace`, menu par rôle, cloche vide), paramètres de la revue, menus publics et liens vers les sections à venir (masqués tant que la route n'existe pas).
1. En parallèle : (A, #47) Actualités + Appels à contributions + RSS ; (B, #48) Événements ; (C, #49) Contact + La revue (comités, paramètres) + Instructions/documents + Soumettre (page) + pages légales ; (D, #50) Numéros (types, filtres, page numéro, PDF complet, couverture) + page article enrichie + DOI.
2. Puis, dans l'ordre : (E, #51) Inscription, comptes, Mon compte, Utilisateurs & rôles ; (F, #52) Soumission en ligne + Mes soumissions ; (G, #53) Circuit éditorial + espace évaluateur + messages + tableau de bord ; (H, #54) Notifications ; (I, #55) Éditeur d'article + Créer un numéro (publication, DOI) ; (J, #56) Version anglaise.

## 11. Version anglaise

Interface traduite (`lang/fr`, `lang/en`, toutes les chaînes via `__()`), sélecteur « English / Français » dans l'en-tête, choix mémorisé en session (et `?lang=`), `<html lang>` et `hreflang` corrects. Contenus : champs EN quand ils existent (titre, résumé), sinon contenu français. Pas de traduction automatique.

**Mise en œuvre (lot J, #56).** Le texte français sert de clé : `lang/…` n'est pas utilisé (le dossier `resources/lang` prime) ; les traductions anglaises sont dans `resources/lang/en.json` (+ `resources/lang/{fr,en}/v2.php` pour les clés techniques). En français, `__()` renvoie le texte tel quel. Sélecteur : `lang.switch` (`/langue/{fr|en}?retour=/chemin`, GET ou POST), middleware `SetLocale` (session > `users.locale` > `fr`, seulement si le flag v2 est actif, `/admin` reste en français). Le paramètre `?hl=fr|en` (hreflang) remplace `?lang=` qui est déjà le filtre de langue des publications. Contenus : `title_en` / `en_abstract` des articles ; les actualités, appels, événements, pages légales, comités et normes n'ont pas de version anglaise (mention « Available in French only. »). Notifications et courriels sont composés dans la langue du destinataire (`users.locale`).

## 12. Routes et fichiers par lot (posé par le lot 0, #46)

### Mécanisme

- Tout fichier `routes/v2/*.php` est chargé automatiquement par `App\Providers\RouteServiceProvider` (ordre alphabétique) dans le groupe `web` **et** le middleware `design.v2` : toutes ces routes répondent 404 tant que `config('tinga.design_v2')` est faux (l'aperçu `?design=v2` reste honoré en local/staging). **Ne pas modifier `routes/web.php`** : chaque lot ajoute SON fichier.
- Une route de l'espace ou de l'administration v2 ajoute elle-même ses middlewares : `auth` (+ `role:admin|manager` pour `admin.*`, `role:admin` pour ce qui est réservé à la rédaction en chef, `role:reviewer`, `role:author`…). L'administration actuelle (`/admin/...` de `routes/web.php`) est réservée à `admin|manager` (les utilisateurs seulement à `admin`).
- Les menus (`App\Support\Menu`) pointent vers la route de la refonte **si `Route::has()`** puis vers l'ancienne route, sinon masquent l'entrée : un lot n'a pas à les modifier, il suffit de **nommer ses routes comme ci-dessous**. Les routes citées dans un menu (`*.index`, `*.show` de contact, etc.) doivent s'appeler sans paramètre obligatoire.
- Vues : `resources/views/v2/pages/<zone>/<lot>/...` (`web` = public, `espace` = espace, `admin` = administration v2). Layouts : `v2.base` (public), `v2.espace` (espace, `@section('web-content')`), `v2.pages.admin.base` (administration, `@section('admin-content')`).
- Modèles, factories, constantes (étapes, types, catégories, verdicts, langues), rôles, `tinga_setting()` et `config/tinga.php` sont livrés par le lot 0 : les lots ne créent pas de migration de tables du §3 (seulement si une colonne manque vraiment, en migration additive à part, signalée dans la PR).
- Fichiers privés : disque `local` ; publics : disque `public` (§0).

### Noms de routes

Public (`/` sans préfixe imposé, URL libres) :
`v2.news.index|show|rss`, `v2.calls.index|show`, `v2.events.index|show`, `v2.contact.show|send`, `v2.about`, `v2.instructions`, `v2.submit-info`, `v2.legal.terms|privacy`, `v2.issues.index|show`, `v2.register`. Lot J : `lang.switch`.

Espace (préfixe `/espace`) :
`espace.dashboard` (lot 0), `espace.account`, `espace.submissions.*` (auteur : `index`, `create`, `show`…), `espace.reviews.*` (évaluateur), `espace.pipeline.*`, `espace.dossier.*` (`index` = liste des dossiers, `show`), `espace.notifications.*` (`index`).

Administration v2 (préfixe `/admin`, `role:admin|manager`) :
`admin.news.*`, `admin.calls.*`, `admin.events.*`, `admin.contact-messages.*`, `admin.committees.*`, `admin.documents.*`, `admin.settings.*` (admin seul), `admin.users-roles.*` (admin seul), `admin.issues-v2.*` (`create`, `edit`…), `admin.editor.*` (éditeur d'article). Chaque groupe expose un `index` sans paramètre (lien du menu). Les routes existantes `admin.articles.*`, `admin.volumes.*`, `admin.disciplines.*`, `admin.users.*`, `admin.issues.*`, `admin.account.*` ne changent pas.

### Par lot

| Lot | Issue | Fichier de routes | Dossiers de vues (sous `resources/views/v2/pages/`) | Noms de routes |
|---|---|---|---|---|
| A | #47 | `routes/v2/news.php` | `web/news`, `web/calls`, `admin/news`, `admin/calls` | `v2.news.*`, `v2.calls.*`, `admin.news.*`, `admin.calls.*` |
| B | #48 | `routes/v2/events.php` | `web/events`, `admin/events` | `v2.events.*`, `admin.events.*` |
| C | #49 | `routes/v2/contact.php`, `routes/v2/revue.php` | `web/contact`, `web/revue`, `web/legal`, `admin/contact-messages`, `admin/committees`, `admin/documents`, `admin/settings` | `v2.contact.*`, `v2.about`, `v2.instructions`, `v2.submit-info`, `v2.legal.*`, `admin.contact-messages.*`, `admin.committees.*`, `admin.documents.*`, `admin.settings.*` |
| D | #50 | `routes/v2/issues.php` | `web/issues-v2` (page numéro, liste) ; page article : vues `web/articles` existantes | `v2.issues.*` (+ DOI : service dédié) |
| E | #51 | `routes/v2/accounts.php` | `web/register`, `espace/account`, `admin/users-roles` | `v2.register`, `espace.account`, `admin.users-roles.*` |
| F | #52 | `routes/v2/submissions.php` | `espace/submissions` | `espace.submissions.*` |
| G | #53 | `routes/v2/workflow.php` | `espace/pipeline`, `espace/dossier`, `espace/reviews` ; enrichit `espace/dashboard` et `Espace\DashboardController` | `espace.pipeline.*`, `espace.dossier.*`, `espace.reviews.*` |
| H | #54 | `routes/v2/notifications.php` | `espace/notifications` | `espace.notifications.*` |
| I | #55 | `routes/v2/editor.php` | `admin/editor`, `admin/issues-v2` | `admin.editor.*`, `admin.issues-v2.*` |
| J | #56 | `routes/v2/lang.php` + `lang/fr`, `lang/en` | (toutes, via `__()`) | `lang.switch` |

Contrôleurs : sous-dossier par lot (`App\Http\Controllers\Web\…`, `Espace\…`, `Admin\…`) avec des noms propres au lot, pour éviter les conflits de fichiers. Tests : `tests/Feature/Refonte<Lot><Sujet>Test.php`.

### Ce que le lot 0 fournit

- Migrations additives (tables du §3) et rôles `manager` / `reviewer` (migration idempotente), permissions : `gérer-soumissions`, `décider-soumission`, `gérer-numéros`, `gérer-contenus`, `gérer-utilisateurs-rôles`, `évaluer-soumission`, `soumettre-article`.
- Modèles et factories : `Call`, `News`, `Event` (+ `EventSpeaker`, `EventAttachment`), `ContactMessage`, `Committee` / `CommitteeMember`, `Document`, `JournalSetting`, `Submission` (+ `SubmissionFile`, `SubmissionEvent`, `SubmissionMessage`), `ReviewAssignment`, `Review` ; constantes `Submission::STAGES|TRANSITIONS|DECLARATIONS`, `Issue::TYPES`, `News::CATEGORIES`, `Review::VERDICTS|CRITERIA`, `Committee::KEYS`, `Document::CATEGORIES`, `SubmissionFile::TYPES`, `ReviewAssignment::STATUSES`, `Submission::languages()`.
- `tinga_setting('journal.issn')` (cache ; valeurs par défaut dans `config/tinga.php` → `settings_defaults`) ; écran d'administration : lot C.
- Config `config/tinga.php` : `doi_prefix`, `workflow.stage_days`, `article_languages`, `max_file_kb`, `allowed_extensions`.
- Connexion `/login` multi-rôles en design v2 ; `/espace` (coque, menu par rôle, cloche) ; `Menu` public et pied de page.
- Limite connue : `users.bio` existe en `varchar(255)` (pas de `change()` vers `text`) ; le lot E décidera (nouvelle colonne `biography` text, ou limite de 255 caractères).
