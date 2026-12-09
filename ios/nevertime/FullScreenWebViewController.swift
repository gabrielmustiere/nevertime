import HotwireNative
import UIKit
import WebKit

/// Écran web immersif (accueil) : sans barre de titre, la page passe sous la barre d'état.
///
/// Les safe areas du haut sont gérées côté web (`viewport-fit=cover` + `env(safe-area-inset-top)`).
/// La WebView étant partagée par les écrans d'un même navigator, l'ajustement des insets
/// n'est modifié que le temps où cet écran l'affiche.
final class FullScreenWebViewController: HotwireWebViewController {
    /// Valeur de `view_controller` dans la path configuration (`AppNativeConfiguration::FULL_SCREEN_VIEW_CONTROLLER`).
    static let viewControllerIdentifier = "full_screen"

    override var preferredStatusBarStyle: UIStatusBarStyle { .lightContent }

    override func viewWillAppear(_ animated: Bool) {
        super.viewWillAppear(animated)
        navigationController?.setNavigationBarHidden(true, animated: animated)
    }

    override func viewWillDisappear(_ animated: Bool) {
        super.viewWillDisappear(animated)
        navigationController?.setNavigationBarHidden(false, animated: animated)
    }

    override func viewSafeAreaInsetsDidChange() {
        super.viewSafeAreaInsetsDidChange()
        updateBottomInset()
    }

    override func visitableDidActivateWebView(_ webView: WKWebView) {
        super.visitableDidActivateWebView(webView)
        webView.scrollView.contentInsetAdjustmentBehavior = .never
        updateBottomInset()
    }

    override func visitableWillDeactivateWebView() {
        if let scrollView = visitableView.webView?.scrollView {
            scrollView.contentInsetAdjustmentBehavior = .automatic
            scrollView.contentInset = .zero
            scrollView.verticalScrollIndicatorInsets = .zero
        }
        super.visitableWillDeactivateWebView()
    }

    /// Sans ajustement automatique, la barre d'onglets recouvrirait le bas de la page.
    private func updateBottomInset() {
        guard let scrollView = visitableView.webView?.scrollView,
              scrollView.contentInsetAdjustmentBehavior == .never
        else { return }

        scrollView.contentInset.bottom = view.safeAreaInsets.bottom
        scrollView.verticalScrollIndicatorInsets.bottom = view.safeAreaInsets.bottom
    }
}
