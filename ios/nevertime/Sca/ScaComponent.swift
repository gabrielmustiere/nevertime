import HotwireNative
import UIKit

/// Bridge component « sca » (POC story 002, ADR-0004) : la page web déclenche,
/// le natif affiche récapitulatif et PIN puis délègue au `ScaSdk`.
/// Contrat des messages : voir `assets/controllers/bridge/sca_controller.js`.
final class ScaComponent: BridgeComponent {
    override nonisolated class var name: String { "sca" }

    private let sdk: ScaSdk = FakeScaSdk()
    private var modal: UINavigationController?

    private var viewController: UIViewController? {
        delegate?.destination as? UIViewController
    }

    override func onReceive(message: Message) {
        let data = (try? JSONSerialization.jsonObject(with: Data(message.jsonData.utf8))) as? [String: Any] ?? [:]
        Task {
            let result: [String: Any]
            switch message.event {
            case "enroll": result = await enroll(data)
            case "sign": result = await sign(data)
            case "changePin": result = await changePin()
            case "reset":
                sdk.reset()
                result = ["ok": true]
            default: return
            }
            answer(message.event, result)
        }
    }

    // MARK: - Événements

    private func enroll(_ data: [String: Any]) async -> [String: Any] {
        guard let code = data["activationCode"] as? String,
              let url = (data["activationUrl"] as? String).flatMap(URL.init(string:))
        else { return failure(.invalidActivationCode) }

        return await withCheckedContinuation { continuation in
            show(ScaPinViewController(
                heading: "Activer le wallet",
                message: "Choisissez un code secret à 6 chiffres.",
                offersBiometry: sdk.canUseBiometry,
                onSubmit: { [self] pin, biometry in
                    do throws(ScaError) {
                        try await sdk.provision(activationCode: code, activationURL: url, pin: pin, enableBiometry: biometry)
                        finish(continuation, ["ok": true])
                    } catch {
                        finish(continuation, failure(error))
                    }
                    return nil
                },
                onCancel: { [self] in finish(continuation, failure(.cancelled)) }
            ))
        }
    }

    private func sign(_ data: [String: Any]) async -> [String: Any] {
        guard let url = data["url"] as? String, let body = data["body"] as? [String: Any] else {
            return failure(.cancelled)
        }
        switch sdk.state {
        case .none: return failure(.noWallet)
        case .locked: return failure(.walletLocked)
        case .active: break
        }

        let confirmed = await withCheckedContinuation { continuation in
            show(ScaRecapViewController(
                body: body,
                onConfirm: { continuation.resume(returning: true) },
                onCancel: { [self] in
                    closeModal()
                    continuation.resume(returning: false)
                }
            ))
        }
        guard confirmed else { return failure(.cancelled) }

        if case .active(biometryEnabled: true) = sdk.state {
            do throws(ScaError) {
                let jws = try await sdk.sign(url: url, body: body, credential: .biometry)
                closeModal()
                return ["jws": jws]
            } catch .biometryFallback {
                // L'utilisateur a choisi le code secret : on enchaîne sur la saisie du PIN.
            } catch {
                closeModal()
                return failure(error)
            }
        }

        return await withCheckedContinuation { continuation in
            show(ScaPinViewController(
                heading: "Code secret",
                message: "Saisissez votre code pour signer le virement.",
                onSubmit: { [self] pin, _ in
                    do throws(ScaError) {
                        let jws = try await sdk.sign(url: url, body: body, credential: .pin(pin))
                        finish(continuation, ["jws": jws])
                    } catch .wrongPin(let remaining) {
                        return "Code incorrect. \(remaining) essai(s) restant(s)."
                    } catch {
                        finish(continuation, failure(error))
                    }
                    return nil
                },
                onCancel: { [self] in finish(continuation, failure(.cancelled)) }
            ))
        }
    }

    private func changePin() async -> [String: Any] {
        switch sdk.state {
        case .none: return failure(.noWallet)
        case .locked: return failure(.walletLocked)
        case .active: break
        }

        return await withCheckedContinuation { continuation in
            let newPin = ScaPinViewController(
                heading: "Nouveau code",
                message: "Choisissez votre nouveau code à 6 chiffres.",
                onSubmit: { [self] pin, _ in
                    do throws(ScaError) {
                        try sdk.changePin(to: pin)
                        finish(continuation, ["ok": true])
                    } catch {
                        finish(continuation, failure(error))
                    }
                    return nil
                },
                onCancel: { [self] in finish(continuation, failure(.cancelled)) }
            )
            show(ScaPinViewController(
                heading: "Code actuel",
                message: "Saisissez votre code actuel.",
                onSubmit: { [self] pin, _ in
                    do throws(ScaError) {
                        try sdk.checkPin(pin)
                        show(newPin)
                    } catch .wrongPin(let remaining) {
                        return "Code incorrect. \(remaining) essai(s) restant(s)."
                    } catch {
                        finish(continuation, failure(error))
                    }
                    return nil
                },
                onCancel: { [self] in finish(continuation, failure(.cancelled)) }
            ))
        }
    }

    // MARK: - Présentation et réponses

    /// Premier écran : modale plein écran ; écrans suivants : empilés dans la même modale.
    private func show(_ screen: UIViewController) {
        if let modal {
            modal.pushViewController(screen, animated: true)
            return
        }
        let navigation = UINavigationController(rootViewController: screen)
        navigation.isModalInPresentation = true
        modal = navigation
        viewController?.present(navigation, animated: true)
    }

    private func closeModal() {
        modal?.dismiss(animated: true)
        modal = nil
    }

    private func finish(_ continuation: CheckedContinuation<[String: Any], Never>, _ result: [String: Any]) {
        closeModal()
        continuation.resume(returning: result)
    }

    private func failure(_ error: ScaError) -> [String: Any] {
        ["error": error.bridgeCode]
    }

    private func answer(_ event: String, _ payload: [String: Any]) {
        guard let data = try? JSONSerialization.data(withJSONObject: payload) else { return }
        reply(to: event, with: String(decoding: data, as: UTF8.self))
    }
}
