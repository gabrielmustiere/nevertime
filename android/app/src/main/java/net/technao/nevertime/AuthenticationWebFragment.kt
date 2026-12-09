package net.technao.nevertime

import android.os.Bundle
import android.view.View
import androidx.activity.addCallback
import dev.hotwire.navigation.destinations.HotwireDestinationDeepLink

/**
 * Connexion, ouverte en modale (`AppNativeConfiguration::AUTHENTICATION_FRAGMENT_URI`) :
 * non fermable, la seule issue est de se connecter. Sans croix dans la barre de titre,
 * et le bouton retour quitte l'app plutôt que de révéler les onglets hors session.
 */
@HotwireDestinationDeepLink(uri = "hotwire://fragment/web/authentication")
class AuthenticationWebFragment : AppWebFragment() {
    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        toolbarForNavigation()?.navigationIcon = null
        requireActivity().onBackPressedDispatcher.addCallback(viewLifecycleOwner) {
            requireActivity().finish()
        }
    }
}
