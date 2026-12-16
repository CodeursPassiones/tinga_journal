# Polices Noto (auto-hébergées)

Utilisées par `public/assets/css/v2/tinga.css`. Pour chaque graisse, deux fichiers WOFF2 :

- `-latin.woff2` : sous-ensemble `latin` standard de Google Fonts (U+0000-00FF, ponctuation U+2000-206F, €, etc.) ;
- `-latin-ext.woff2` : sous-ensemble **sur mesure** U+0100-02AF, U+0300-036F, U+1E00-1EFF.

| Fichier | Graisse |
|---|---|
| `NotoSerif-Regular` | 400 |
| `NotoSerif-Italic` | 400 italique |
| `NotoSerif-SemiBold` | 600 |
| `NotoSerif-Bold` | 700 |
| `NotoSans-Regular` | 400 |
| `NotoSans-SemiBold` | 600 |
| `NotoSans-Bold` | 700 |

## Pourquoi un `latin-ext` sur mesure

Le `latin-ext` standard de Google contient ɩ ŋ ɛ ɔ ʊ mais **pas** les accents combinants (U+0301 est rangé dans le sous-ensemble `vietnamese`). Or « Tɩ́ɩ́ŋá » et les tons des langues du Togo s'écrivent avec ces accents : la lettre et son accent doivent être dans le même fichier pour que l'accent soit bien placé. Le fichier `latin-ext` réunit donc lettres étendues (U+0100-02AF), accents combinants (U+0300-036F) et lettres accentuées (U+1E00-1EFF).

Les blocs Latin étendu C et D (U+2C60-2C7F, U+A720-A7FF) et les symboles monétaires autres que € ne sont pas inclus : ils s'affichent avec la police de secours.

## Régénérer

Avec l'API Google Fonts (paramètre `text=`, limité à environ 5 600 caractères d'URL, ce qui fixe la plage ci-dessus) :

- `latin` : `https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,400` puis le fichier du bloc `/* latin */` ;
- `latin-ext` : même URL suivie de `&text=` et des caractères U+0100-02AF, U+0300-036F et U+1E00-1EFF encodés en URL.

Envoyer un User-Agent de navigateur récent pour obtenir du WOFF2.

## Licence

SIL Open Font License 1.1 (`OFL.txt`) : redistribution et auto-hébergement autorisés.
