//
//  nevertimeApp.swift
//  nevertime
//
//  Created by Gabriel Mustiere on 29/05/2026.
//

import HotwireNative
import UIKit
import WebKit

@main
class AppDelegate: UIResponder, UIApplicationDelegate {
    func application(_ application: UIApplication, didFinishLaunchingWithOptions launchOptions: [UIApplication.LaunchOptionsKey: Any]?) -> Bool {
        // Comportement de chaque URL (modale, plein écran, pull-to-refresh) : servi par Symfony.
        Hotwire.loadPathConfiguration(from: [.server(rootURL.appending(path: "config/ios_v1.json"))])
        Hotwire.registerBridgeComponents([ScaComponent.self])
        // L'ouverture de compte se ferme par un bouton système (jamais la connexion : AppWebViewController).
        Hotwire.config.showDoneButtonOnModals = true
        Hotwire.config.defaultViewController = { url in AppWebViewController(url: url) }

        Hotwire.config.makeCustomWebView = { configuration in
            let js = "var s=document.createElement('style');s.textContent='input,select,textarea{font-size:max(16px,1em)!important}';(document.head||document.documentElement).appendChild(s);"
            let script = WKUserScript(source: js, injectionTime: .atDocumentEnd, forMainFrameOnly: false)
            configuration.userContentController.addUserScript(script)
            return WKWebView(frame: .zero, configuration: configuration)
        }

        return true
    }

    func application(_ application: UIApplication, configurationForConnecting connectingSceneSession: UISceneSession, options: UIScene.ConnectionOptions) -> UISceneConfiguration {
        let config = UISceneConfiguration(name: nil, sessionRole: connectingSceneSession.role)
        config.delegateClass = SceneDelegate.self
        return config
    }
}
