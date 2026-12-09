<?php

declare(strict_types=1);

namespace App\Shared\Native;

use Symfony\UX\Native\Attribute\AsNativeConfiguration;
use Symfony\UX\Native\Attribute\AsNativeConfigurationProvider;
use Symfony\UX\Native\Configuration\Configuration;
use Symfony\UX\Native\Configuration\Rule;

/**
 * Path configuration des apps Hotwire Native iOS et Android.
 *
 * Les deux plateformes partagent les mêmes règles : chacune ignore la
 * propriété de l'autre (`view_controller` pour iOS, `uri` pour Android).
 * Hotwire fusionne les règles dans l'ordre et la dernière l'emporte :
 * la règle générique `.*` doit donc rester en tête.
 *
 * En dev (debug), la config est servie dynamiquement à l'URL du path.
 * En prod, exécuter `symfony console ux:native:build-configs`.
 *
 * Attention : un JSON généré dans `public/config/` est servi par le serveur web
 * avant la config dynamique, et les apps le gardent en cache HTTP. En dev, ne pas
 * y laisser de fichier généré (dossier ignoré par git), sinon les règles ci-dessous
 * ne sont pas appliquées.
 */
#[AsNativeConfigurationProvider]
final class AppNativeConfiguration
{
    public const string FULL_SCREEN_VIEW_CONTROLLER = 'full_screen';
    public const string FULL_SCREEN_FRAGMENT_URI = 'hotwire://fragment/web/full_screen';
    public const string AUTHENTICATION_VIEW_CONTROLLER = 'authentication';
    public const string AUTHENTICATION_FRAGMENT_URI = 'hotwire://fragment/web/authentication';

    #[AsNativeConfiguration('/config/ios_v1.json')]
    public function iosV1(): Configuration
    {
        return new Configuration(rules: $this->rules());
    }

    #[AsNativeConfiguration('/config/android_v1.json')]
    public function androidV1(): Configuration
    {
        return new Configuration(rules: $this->rules());
    }

    /**
     * @return list<Rule>
     */
    private function rules(): array
    {
        return [
            // Par défaut : écran poussé dans l'onglet courant, barre de titre système.
            new Rule(
                patterns: ['.*'],
                properties: [
                    'context' => 'default',
                    'uri' => 'hotwire://fragment/web',
                    'pull_to_refresh_enabled' => true,
                ],
            ),
            // Accueil : immersif, bandeau sous la barre d'état, sans barre de titre.
            // Chemin vide accepté : l'onglet démarre sur l'URL racine sans slash.
            new Rule(
                patterns: ['^/?$'],
                properties: [
                    'view_controller' => self::FULL_SCREEN_VIEW_CONTROLLER,
                    'uri' => self::FULL_SCREEN_FRAGMENT_URI,
                ],
            ),
            // Connexion et ouverture de compte : feuilles ouvertes par-dessus l'écran courant,
            // sans geste de fermeture (l'ouverture de compte peut être poussée dans la connexion).
            // Tout le préfixe du parcours (dont sa route de fermeture) reste dans la modale :
            // la redirection « historical location » part ainsi de la modale et la ferme.
            new Rule(
                patterns: ['/login$', '^/ouverture-de-compte'],
                properties: [
                    'context' => 'modal',
                    'pull_to_refresh_enabled' => false,
                    'modal_dismiss_gesture_enabled' => false,
                ],
            ),
            // Connexion : non fermable, seule issue = se connecter (pas d'onglets hors session).
            new Rule(
                patterns: ['/login$'],
                properties: [
                    'view_controller' => self::AUTHENTICATION_VIEW_CONTROLLER,
                    'uri' => self::AUTHENTICATION_FRAGMENT_URI,
                ],
            ),
        ];
    }
}
