package net.technao.nevertime

import dev.hotwire.core.turbo.errors.HttpError
import dev.hotwire.core.turbo.errors.VisitError
import dev.hotwire.navigation.destinations.HotwireDestinationDeepLink
import dev.hotwire.navigation.fragments.HotwireWebFragment

/**
 * Écran web par défaut de l'app.
 *
 * Non connecté : le serveur répond 401 (`NativeAppEntryPoint`) ; la connexion s'ouvre
 * alors en modale (path configuration), ce qui masque la barre de navigation inférieure.
 */
@HotwireDestinationDeepLink(uri = "hotwire://fragment/web")
open class AppWebFragment : HotwireWebFragment() {
    override fun onVisitErrorReceived(location: String, error: VisitError) {
        if (error is HttpError.ClientError.Unauthorized) {
            navigator.route("$ROOT_URL/login")
            return
        }
        super.onVisitErrorReceived(location, error)
    }
}
