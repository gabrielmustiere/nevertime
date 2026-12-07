import Foundation

/// Contrat du SDK SCA vu par l'app (POC story 002, ADR-0004).
///
/// `FakeScaSdk` l'implémente pour le POC ; le SDK Treezor réel le remplacera
/// sans toucher au bridge component ni au web.
protocol ScaSdk: AnyObject {
    var state: ScaWalletState { get }
    var canUseBiometry: Bool { get }

    /// Crée la clé, enregistre le PIN et provisionne le wallet auprès du serveur d'activation.
    func provision(activationCode: String, activationURL: URL, pin: String, enableBiometry: Bool) async throws(ScaError)
    /// Signe `{url, body}` en JWS ES256 après authentification locale.
    func sign(url: String, body: [String: Any], credential: ScaCredential) async throws(ScaError) -> String
    func checkPin(_ pin: String) throws(ScaError)
    func changePin(to newPin: String) throws(ScaError)
    func reset()
}

enum ScaWalletState: Equatable {
    case none
    case active(biometryEnabled: Bool)
    case locked
}

enum ScaCredential {
    case pin(String)
    case biometry
}

enum ScaError: Error, Equatable {
    case wrongPin(remainingAttempts: Int)
    case biometryFallback
    case pinAttemptsExhausted
    case walletLocked
    case invalidActivationCode
    case cancelled
    case network
    case noWallet

    /// Code renvoyé au web (codes d'erreur du SDK Treezor quand ils existent).
    var bridgeCode: Any {
        switch self {
        case .pinAttemptsExhausted: 405
        case .walletLocked: 423
        case .invalidActivationCode: 498
        case .cancelled, .biometryFallback, .wrongPin: 499
        case .network: "network"
        case .noWallet: "no_wallet"
        }
    }
}
