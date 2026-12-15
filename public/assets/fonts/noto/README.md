# Polices Noto (auto-hébergées)

Les fichiers ci-dessous sont attendus dans ce dossier (WOFF2, sous-ensembles `latin` et `latin-ext`). Ils ne sont pas versionnés pour l'instant : sans eux, `public/assets/css/v2/tinga.css` retombe sur la pile système (Georgia / police sans-serif du système).

Pour chaque nom, deux fichiers : `-latin.woff2` et `-latin-ext.woff2`.

- `NotoSerif-Regular` (400)
- `NotoSerif-Italic` (400 italique)
- `NotoSerif-SemiBold` (600)
- `NotoSerif-Bold` (700)
- `NotoSans-Regular` (400)
- `NotoSans-SemiBold` (600)
- `NotoSans-Bold` (700)

Exemple : `NotoSerif-Regular-latin.woff2`, `NotoSerif-Regular-latin-ext.woff2`.

## Où les obtenir

- Google Fonts (Noto Serif / Noto Sans), ou le dépôt https://github.com/notofonts ; ou https://gwfh.mranftl.com/fonts (google-webfonts-helper) pour obtenir directement les WOFF2 par sous-ensemble.
- Les caractères africains (ɩ ŋ ɛ ɔ) et les tons combinants (Tɩ́ɩ́ŋá) relèvent de `latin-ext` et des diacritiques combinants (U+0300-036F) : vérifier leur présence après ajout.

## Licence

SIL Open Font License 1.1 (OFL) : redistribution et auto-hébergement autorisés. Conserver le texte de la licence avec les fichiers.
