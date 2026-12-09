<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Native;

use App\Shared\Native\AppNativeConfiguration;
use PHPUnit\Framework\TestCase;
use Symfony\UX\Native\Configuration\Rule;

final class AppNativeConfigurationTest extends TestCase
{
    public function testGenericRuleComesFirstSoSpecificRulesWin(): void
    {
        $first = $this->rules()[0];

        self::assertSame(['.*'], $first->patterns);
        self::assertSame('default', $first->properties['context'] ?? null);
    }

    public function testHomeIsFullScreenOnBothPlatforms(): void
    {
        // L'onglet Comptes démarre sur l'URL racine sans slash : chemin vide.
        foreach (['/', ''] as $path) {
            $properties = $this->propertiesFor($path);

            self::assertSame(AppNativeConfiguration::FULL_SCREEN_VIEW_CONTROLLER, $properties['view_controller'] ?? null, $path);
            self::assertSame(AppNativeConfiguration::FULL_SCREEN_FRAGMENT_URI, $properties['uri'] ?? null, $path);
        }
    }

    public function testOtherScreensUseTheDefaultScreen(): void
    {
        $properties = $this->propertiesFor('/comptes/courant');

        self::assertArrayNotHasKey('view_controller', $properties);
        self::assertSame('hotwire://fragment/web', $properties['uri'] ?? null);
        self::assertSame('default', $properties['context'] ?? null);
        self::assertTrue($properties['pull_to_refresh_enabled'] ?? null);
    }

    public function testLoginAndOnboardingOpenAsModalsWithoutPullToRefresh(): void
    {
        // La route de fermeture reste dans la modale, sinon la redirection « refresh » boucle.
        foreach (['/login', '/ouverture-de-compte', '/ouverture-de-compte/fermer'] as $path) {
            $properties = $this->propertiesFor($path);

            self::assertSame('modal', $properties['context'] ?? null, $path);
            self::assertFalse($properties['pull_to_refresh_enabled'] ?? null, $path);
            self::assertFalse($properties['modal_dismiss_gesture_enabled'] ?? null, $path);
        }
    }

    public function testLoginUsesTheNonDismissibleAuthenticationScreen(): void
    {
        $properties = $this->propertiesFor('/login');

        self::assertSame(AppNativeConfiguration::AUTHENTICATION_VIEW_CONTROLLER, $properties['view_controller'] ?? null);
        self::assertSame(AppNativeConfiguration::AUTHENTICATION_FRAGMENT_URI, $properties['uri'] ?? null);
        self::assertArrayNotHasKey('view_controller', $this->propertiesFor('/ouverture-de-compte'));
    }

    public function testIosAndAndroidShareTheSameRules(): void
    {
        $configuration = new AppNativeConfiguration();

        self::assertEquals($configuration->iosV1()->toArray(), $configuration->androidV1()->toArray());
    }

    /**
     * @return array<Rule>
     */
    private function rules(): array
    {
        return (new AppNativeConfiguration())->iosV1()->rules ?? [];
    }

    /**
     * Fusionne les règles qui correspondent au chemin, comme Hotwire Native (la dernière l'emporte).
     *
     * @return array<string, mixed>
     */
    private function propertiesFor(string $path): array
    {
        $properties = [];
        foreach ($this->rules() as $rule) {
            foreach ($rule->patterns ?? [] as $pattern) {
                if (1 === preg_match('#' . $pattern . '#', $path)) {
                    $properties = array_merge($properties, $rule->properties ?? []);
                    break;
                }
            }
        }

        return $properties;
    }
}
