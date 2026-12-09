import HotwireNative
import UIKit

let rootURL = URL(string: "https://nevertime.wip")!

class SceneDelegate: UIResponder, UIWindowSceneDelegate {
    var window: UIWindow?

    /// Un navigator par onglet ; seul l'onglet sélectionné se charge au démarrage
    /// (sinon un visiteur déconnecté verrait une modale de connexion par onglet).
    private lazy var tabBarController = HotwireTabBarController(navigatorDelegate: self, lazyLoadTabs: true)

    func scene(_ scene: UIScene, willConnectTo session: UISceneSession, options connectionOptions: UIScene.ConnectionOptions) {
        guard let windowScene = scene as? UIWindowScene else { return }

        window = UIWindow(windowScene: windowScene)
        window?.rootViewController = tabBarController
        window?.makeKeyAndVisible()

        tabBarController.load(HotwireTab.all)
    }
}

extension SceneDelegate: NavigatorDelegate {
    /// Les écrans plein écran et de connexion sont demandés par la path configuration (`view_controller`).
    func handle(proposal: VisitProposal, from navigator: Navigator) -> ProposalResult {
        switch proposal.viewController {
        case FullScreenWebViewController.viewControllerIdentifier:
            .acceptCustom(FullScreenWebViewController(url: proposal.url))
        case AppWebViewController.authenticationIdentifier:
            .acceptCustom(AppWebViewController.authentication(url: proposal.url))
        default:
            .accept
        }
    }

    /// Non connecté : le serveur répond 401 (`NativeAppEntryPoint`) ; la connexion
    /// s'ouvre alors en modale (path configuration), par-dessus la barre d'onglets.
    func visitableDidFailRequest(_ visitable: Visitable, error: HotwireNativeError, retryHandler: RetryBlock?) {
        if error.statusCode == 401 {
            tabBarController.route(rootURL.appending(path: "login"), options: nil, parameters: nil)
            return
        }

        (visitable as? ErrorPresenter)?.presentError(error, retryHandler: retryHandler)
    }
}

extension HotwireTab {
    /// Mêmes sections que la navigation web (`templates/bank/base.html.twig`).
    static let all: [HotwireTab] = [
        HotwireTab(
            title: "Comptes",
            image: UIImage(systemName: "square.grid.2x2"),
            url: rootURL
        ),
        HotwireTab(
            title: "Cartes",
            image: UIImage(systemName: "creditcard"),
            url: rootURL.appending(path: "cartes")
        ),
        HotwireTab(
            title: "Profil",
            image: UIImage(systemName: "person.crop.circle"),
            url: rootURL.appending(path: "profil")
        ),
    ]
}
