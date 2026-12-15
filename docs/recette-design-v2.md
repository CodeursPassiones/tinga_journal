# Recette du nouveau design (issue #19)

À rejouer en **staging**, avec une **copie des données de prod** et `DESIGN_V2=true`, puis vérifier qu'avec `DESIGN_V2=false` rien n'a changé.
Règles de données : `docs/protection-donnees.md` (lancer `php artisan tinga:inventaire --save=...` avant, `--compare=...` après).

## 1. Tests automatiques

`php artisan test` (SQLite en mémoire). Couvre notamment :
- chaque page publique : même statut HTTP en v1 et v2 (`PublicPagesDesignTest`) ;
- pages de connexion (`AuthPagesDesignTest`) et d'administration (`AdminPagesDesignTest`) ;
- connexion admin réussie / refusée / refusée pour un auteur, déconnexion, téléchargement réel d'un PDF et fichier absent, dans les deux designs (`RecetteParcoursTest`).

## 2. Liste de recette manuelle

Tailles : 375×812, 768×1024, bureau. Navigateurs : Chrome, Firefox, Safari mobile.

### Visiteur
- [ ] Accueil → Numéros → un numéro → un article → téléchargement du PDF
- [ ] Recherche de l'en-tête, tri, pagination de la liste des articles
- [ ] Menu mobile : ouverture, fermeture par Échap, retour du focus
- [ ] Titres, noms et mots-clés avec ɩ, ŋ, ɛ, ɔ et les tons : affichage et recherche
- [ ] Pas de défilement horizontal
- [ ] URL inconnue et article inexistant : page 404

### Connexion
- [ ] Connexion réussie, mauvais mot de passe, déconnexion
- [ ] Mot de passe oublié (envoi de l'e-mail) et lien de réinitialisation reçu

### Administration
- [ ] Disciplines, volumes, numéros : créer, modifier, supprimer (volume avec numéros : suppression refusée)
- [ ] Article : métadonnées, fichiers (PDF accepté, autre type refusé), auteurs (associer, créer, retirer), soumettre, publier, dépublier
- [ ] Utilisateurs : créer, modifier, supprimer
- [ ] Compte : informations, mot de passe
- [ ] Menu admin mobile ; pagination des listes

### Accessibilité
- [ ] Navigation au clavier (focus visible, ordre logique, lien d'évitement)
- [ ] Libellés des champs, `alt` des images, `lang="fr"`, un seul `h1`
- [ ] Contrastes (seuil 4,5:1 pour le texte courant)

### Performance
- [ ] Poids des pages et temps de chargement sur connexion lente (voir mesures ci-dessous)

### Rédaction
- [ ] Validation par la rédaction sur staging

## 3. Résultats de la recette locale du 15/12/2026

Base SQLite d'essai (8 articles publiés, 1 brouillon, 6 PDF, auteurs aux noms avec ɩ ŋ ɛ ɔ et tons), `DESIGN_V2=true`, navigateur Chrome intégré. Aucune donnée réelle.

| Parcours | 375 | 768 | Bureau |
|---|---|---|---|
| Visiteur (navigation, PDF, recherche, tri, 404, caractères, débordement) | OK | OK | OK |
| Menu mobile (Échap, focus) | OK | OK | — |
| Connexion réussie / mauvais mot de passe / déconnexion | OK | non rejoué | non rejoué |
| Mot de passe oublié | KO #30 | | |
| `/pass/success` | KO #31 | | |
| Réinitialisation (e-mail non prérempli) | #32 | | |
| Disciplines, numéros, fichiers, auteurs, soumission, compte | OK | non rejoué | non rejoué |
| Volumes (année acceptant du texte) | #36 | | |
| Métadonnées d'article (mauvais numéro dans le titre) | #33 | | |
| Publier / dépublier (lien GET sans confirmation) | OK, #39 | | |
| Utilisateurs (compteur d'articles publiés) | #37 | | |
| Pagination des listes admin | #34 | #34 | #34 |
| PDF d'un article non publié téléchargeable par un visiteur | #35 | | |
| Messages d'alerte (noms de champs bruts, fautes) | #38 | | |
| `?design=v1` (pas de régression) | OK | | OK |

Les défauts #30, #31, #35, #36, #37 et #39 existent aussi dans l'ancien design (code des contrôleurs) : ils ne bloquent pas le passage au nouveau design, mais #35 est à corriger en priorité.

**Accessibilité** : `lang="fr"`, un `h1` par page, lien d'évitement, focus visible, champs tous étiquetés, `alt` présents, aucun contraste de texte sous 4,5:1 (hors « 404 » décoratif masqué aux lecteurs d'écran). Points mineurs : pas de lien d'évitement sur les pages de connexion, `alt` générique des images d'articles, petites cibles des liens dans le texte, Échap ne ferme pas les alertes SweetAlert.

**Poids des pages** (sans compression, sans polices Noto) : accueil 3,9 Mo → 1,0 Mo ; article 3,5 Mo → 0,9 Mo ; connexion 3,2 Mo → 0,64 Mo. Pistes : #40.

**Reste à faire** : Firefox et Safari mobile, parcours de formulaires en 768 et bureau, lien de réinitialisation réel (e-mail), recette sur copie des données de prod en staging, validation par la rédaction.
