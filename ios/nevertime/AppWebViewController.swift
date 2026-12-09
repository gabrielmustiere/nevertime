import HotwireNative
import UIKit

/// Écran web par défaut de l'app.
///
/// Le bouton « OK » des modales (`showDoneButtonOnModals`) n'apparaît qu'à la racine
/// d'une modale fermable : jamais sur la connexion, ni sur un écran poussé dans une modale
/// (l'ouverture de compte lancée depuis la connexion ne doit pas fermer la connexion).
class AppWebViewController: HotwireWebViewController {
    /// Valeur de `view_controller` de la connexion (`AppNativeConfiguration::AUTHENTICATION_VIEW_CONTROLLER`).
    static let authenticationIdentifier = "authentication"

    private var isDismissible = true

    static func authentication(url: URL) -> AppWebViewController {
        let controller = AppWebViewController(url: url)
        controller.isDismissible = false
        return controller
    }

    override func viewWillAppear(_ animated: Bool) {
        super.viewWillAppear(animated)

        let isModalRoot = navigationController?.viewControllers.first === self
        if !isDismissible || !isModalRoot {
            navigationItem.rightBarButtonItem = nil
        }
    }
}
