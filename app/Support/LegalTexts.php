<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Pages légales : texte des paramètres (Markdown), sinon texte par défaut ci-dessous.
 * Les textes par défaut sont PROVISOIRES et doivent être validés par la revue.
 */
class LegalTexts
{
    public static function terms(): string
    {
        $custom = tinga_setting('journal.terms');

        return is_string($custom) && trim($custom) !== '' ? $custom : static::defaultTerms();
    }

    public static function privacy(): string
    {
        $custom = tinga_setting('journal.privacy');

        return is_string($custom) && trim($custom) !== '' ? $custom : static::defaultPrivacy();
    }

    /** Markdown sûr : HTML brut retiré, liens dangereux refusés. */
    public static function render(string $markdown): string
    {
        return Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public static function defaultTerms(): string
    {
        $name = tinga_setting('journal.name', 'Tɩ́ɩ́ŋá');
        $publisher = tinga_setting('journal.publisher', '');
        $email = tinga_setting('journal.email', '');

        return <<<MD
*Texte par défaut, à faire valider par la revue avant toute mise en avant.*

## Objet

Les présentes conditions encadrent l'utilisation du site de la revue {$name}, éditée par {$publisher}. En utilisant le site, en créant un compte ou en déposant un manuscrit, vous les acceptez.

## Accès au site et aux publications

La consultation des numéros et des articles publiés est libre et gratuite. La revue peut modifier, suspendre ou interrompre tout ou partie du site, notamment pour maintenance.

## Compte et soumission d'articles

Les informations fournies à l'inscription doivent être exactes. Vous êtes responsable de la confidentialité de votre mot de passe. L'auteur garantit que le manuscrit soumis est original, qu'il n'est pas en cours d'évaluation ailleurs et qu'il respecte les droits des tiers. Les articles sont soumis à une évaluation par les pairs et à un contrôle antiplagiat ; la rédaction décide de la publication.

## Propriété intellectuelle

Les auteurs conservent leurs droits sur leurs textes et autorisent la revue à les publier et à les diffuser en ligne. Toute reproduction doit citer l'auteur, la revue et la référence de l'article. Le logo, la charte graphique et les éléments du site restent la propriété de la revue.

## Comportements interdits

Il est interdit de perturber le fonctionnement du site, d'y accéder sans autorisation à des espaces réservés, d'y déposer des contenus illicites ou d'usurper l'identité d'un tiers. La revue peut suspendre un compte en cas de manquement.

## Responsabilité

Les opinions exprimées dans les articles engagent leurs seuls auteurs. La revue s'efforce d'assurer la disponibilité du site sans pouvoir la garantir.

## Contact

Pour toute question : {$email}.
MD;
    }

    public static function defaultPrivacy(): string
    {
        $name = tinga_setting('journal.name', 'Tɩ́ɩ́ŋá');
        $publisher = tinga_setting('journal.publisher', '');
        $email = tinga_setting('journal.email', '');

        return <<<MD
*Texte par défaut, à faire valider par la revue avant toute mise en avant.*

## Responsable du traitement

La revue {$name}, éditée par {$publisher}, est responsable du traitement des données décrit ci-dessous. Contact : {$email}.

## Données collectées et finalités

- **Comptes** (auteurs, évaluateurs, rédaction) : nom, prénom, adresse électronique, institution, identifiant ORCID facultatif, mot de passe (conservé sous forme chiffrée). Finalité : accès à l'espace éditorial et suivi des dossiers.
- **Soumissions et évaluations** : manuscrits, résumés, coauteurs, rapports d'évaluation, messages échangés avec la rédaction. Finalité : traitement éditorial et évaluation par les pairs.
- **Messages de contact** : nom, adresse électronique, sujet et contenu du message, ainsi qu'une empreinte non réversible de l'adresse IP (l'adresse elle-même n'est pas conservée). Finalité : répondre à votre demande et limiter les envois abusifs.
- **Journaux techniques** : données de connexion nécessaires à la sécurité et au bon fonctionnement du site.

## Base légale

L'exécution du service demandé (compte, soumission), l'intérêt légitime de la revue (sécurité, prévention des abus) et, pour le formulaire de contact, votre consentement.

## Durée de conservation

- Comptes : tant que le compte est actif, puis suppression sur demande.
- Soumissions et évaluations : pendant la durée du traitement éditorial, puis archivage éditorial ; les articles publiés restent publics.
- Messages de contact : au plus [durée à fixer par la revue, par exemple 24 mois] après leur traitement.

## Destinataires

Les données sont accessibles à la rédaction et, pour les évaluations, aux évaluateurs concernés dans le respect de l'anonymat (double aveugle). Elles ne sont ni vendues ni cédées à des tiers.

## Vos droits

Vous pouvez demander l'accès, la rectification ou la suppression de vos données, ou vous opposer à leur traitement, en écrivant à {$email}. Vous pouvez aussi introduire une réclamation auprès de l'autorité de protection des données compétente.

## Cookies

Le site utilise uniquement les cookies nécessaires au fonctionnement (session, sécurité des formulaires).
MD;
    }
}
