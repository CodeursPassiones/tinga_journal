<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Charte graphique (démo interne)</title>
    <link rel="stylesheet" href="{{ asset('assets/css/v2/tinga.css') }}">
</head>
<body class="tg-v2">
    <header class="tg-on-nuit" style="padding:16px 0">
        <div class="tg-container"><strong>Revue Tinga</strong> &middot; démo interne de la charte</div>
    </header>

    <main class="tg-container" style="padding-top:32px;padding-bottom:48px">
        <x-tg.breadcrumb :items="[['label' => 'Accueil', 'url' => '#'], ['label' => 'Design', 'url' => '#'], ['label' => 'Charte']]" />

        <h1>Charte graphique</h1>
        <p class="tg-subtitle">Fondations du design v2 (page non publique)</p>
        <hr class="tg-rule">

        <h2>Palette</h2>
        <div class="tg-grid" style="grid-template-columns:repeat(auto-fill,minmax(160px,1fr))">
            @foreach ([['Nuit', '#16140B'], ['Olive foncé', '#5F5A22'], ['Survol', '#45411A'], ['Or olive', '#A39C4B'], ['Lumière', '#F2F08E'], ['Papier', '#F7F6EA'], ['Blanc', '#FFFFFF'], ['Gris texte', '#595959'], ['Gris clair', '#6e6e6e'], ['Bordure', '#dcdcdc']] as [$nom, $hex])
                <div class="tg-swatch">
                    <div class="tg-swatch-color" style="background:{{ $hex }}"></div>
                    <div class="tg-swatch-info"><strong>{{ $nom }}</strong><br>{{ $hex }}</div>
                </div>
            @endforeach
        </div>

        <h2 style="margin-top:40px">Typographie</h2>
        <h1>Titre 1 en Noto Serif</h1>
        <h2>Titre 2</h2>
        <h3>Titre 3</h3>
        <p class="tg-subtitle">Sous-titre en italique</p>
        <p>Corps en Noto Sans 15 px, interligne 1,6. Caractères : ɩ ŋ ɛ ɔ Ɩ Ŋ Ɛ Ɔ ; tons : Tɩ́ɩ́ŋá. <a href="#">Lien en olive</a>.</p>
        <p class="tg-muted">Texte secondaire en gris #595959.</p>
        <div class="tg-on-nuit" style="padding:16px"><a href="#">Lien Lumière sur fond nuit</a></div>
        <div class="tg-band" style="padding:16px;margin-top:16px">Bandeau Papier</div>

        <h2 style="margin-top:40px">Boutons</h2>
        <p>
            <x-tg.button>Primaire</x-tg.button>
            <x-tg.button variant="outline">Contour</x-tg.button>
            <x-tg.button variant="link">Lien texte</x-tg.button>
            <x-tg.button variant="disabled">Désactivé</x-tg.button>
            <x-tg.button href="#">Primaire (lien)</x-tg.button>
        </p>

        <h2>Badges</h2>
        <p>
            <x-tg.badge>Article de recherche</x-tg.badge>
            <x-tg.badge>Note de lecture</x-tg.badge>
            <x-tg.badge>Éditorial</x-tg.badge>
        </p>

        <h2>Cartes</h2>
        <div class="tg-grid">
            <x-tg.card title="Titre d'un article" meta="Volume 1, numéro 2 · 2025" badge="Article de recherche" href="#">
                <p>Résumé de l'article.</p>
            </x-tg.card>
            <x-tg.card title="Autre article" meta="Volume 1, numéro 1" badge="Éditorial"><p>Résumé.</p></x-tg.card>
        </div>

        <h2 style="margin-top:40px">Champs</h2>
        <form onsubmit="return false" style="max-width:480px">
            <x-tg.field name="demo_nom" label="Nom" help="Aide sous le champ." />
            <x-tg.field name="demo_email" label="Courriel" type="email" value="invalide" />
            <x-tg.field name="demo_message" label="Message" as="textarea" />
            <x-tg.field name="demo_type" label="Type" as="select" :options="['a' => 'Article', 'b' => 'Note']" />
            <p class="tg-error" style="margin-top:-8px">Exemple de message d'erreur (le composant l'affiche depuis $errors).</p>
            <x-tg.button type="submit">Envoyer</x-tg.button>
        </form>
    </main>

    <footer class="tg-on-nuit" style="padding:24px 0">
        <div class="tg-container">Pied de page sur fond nuit</div>
    </footer>
</body>
</html>
