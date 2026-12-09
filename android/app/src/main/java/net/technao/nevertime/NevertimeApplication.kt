package net.technao.nevertime

import android.app.Application
import android.content.Context
import dev.hotwire.core.bridge.BridgeComponentFactory
import dev.hotwire.core.config.Hotwire
import dev.hotwire.core.turbo.config.PathConfiguration
import dev.hotwire.navigation.config.defaultFragmentDestination
import dev.hotwire.navigation.config.registerBridgeComponents
import dev.hotwire.navigation.config.registerFragmentDestinations
import net.technao.nevertime.sca.ScaComponent

/**
 * Point de configuration Hotwire (exécuté avant la création de l'Activity).
 *
 * Branche la fabrique de WebView sur [WebAuthnWebView] afin que toutes les
 * WebView de l'app activent le pont WebAuthn.
 */
class NevertimeApplication : Application() {
    override fun onCreate() {
        super.onCreate()

        Hotwire.config.makeCustomWebView = { context: Context ->
            WebAuthnWebView(context, null)
        }

        Hotwire.registerBridgeComponents(BridgeComponentFactory("sca", ::ScaComponent))
        // Comportement de chaque URL (modale, plein écran, pull-to-refresh) : servi par Symfony.
        Hotwire.loadPathConfiguration(
            context = this,
            location = PathConfiguration.Location(remoteFileUrl = "$ROOT_URL/config/android_v1.json")
        )
        Hotwire.registerFragmentDestinations(
            AppWebFragment::class,
            FullScreenWebFragment::class,
            AuthenticationWebFragment::class
        )
        Hotwire.defaultFragmentDestination = AppWebFragment::class
    }
}
