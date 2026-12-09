package net.technao.nevertime

import android.os.Bundle
import android.view.View
import androidx.core.view.isVisible
import dev.hotwire.navigation.destinations.HotwireDestinationDeepLink

/**
 * Écran web Hotwire sans toolbar native (équivalent de FullScreenWebViewController iOS),
 * demandé par la path configuration pour l'accueil (`AppNativeConfiguration::FULL_SCREEN_FRAGMENT_URI`).
 *
 * La page occupe tout l'écran, y compris sous la barre d'état : c'est le web
 * qui gère l'espace via `viewport-fit=cover` + `env(safe-area-inset-top)`.
 */
@HotwireDestinationDeepLink(uri = "hotwire://fragment/web/full_screen")
class FullScreenWebFragment : AppWebFragment() {
    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        view.findViewById<View>(dev.hotwire.navigation.R.id.app_bar).isVisible = false
    }
}
