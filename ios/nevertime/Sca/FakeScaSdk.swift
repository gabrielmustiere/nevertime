import CryptoKit
import Foundation
import LocalAuthentication
import Security

/// Faux SDK SCA (POC story 002) : imite le SDK Treezor avec une vraie clé P-256.
///
/// Clé dans le Secure Enclave quand il existe ; le simulateur n'en a pas,
/// on se replie alors sur une clé logicielle conservée dans le Keychain.
final class FakeScaSdk: ScaSdk {
    private static let maxPinAttempts = 3

    private struct WalletRecord: Codable {
        var keyData: Data
        var secureEnclave: Bool
        var pinSalt: Data
        var pinHash: Data
        var failedAttempts: Int
        var locked: Bool
        var biometry: Bool
    }

    private struct ActivationError: Decodable {
        let error: Int?
    }

    var state: ScaWalletState {
        guard let record = load() else { return .none }
        return record.locked ? .locked : .active(biometryEnabled: record.biometry)
    }

    var canUseBiometry: Bool {
        LAContext().canEvaluatePolicy(.deviceOwnerAuthenticationWithBiometrics, error: nil)
    }

    func provision(activationCode: String, activationURL: URL, pin: String, enableBiometry: Bool) async throws(ScaError) {
        let key: SigningKey
        do {
            key = try SigningKey.generate()
        } catch {
            throw .network
        }

        var request = URLRequest(url: activationURL)
        request.httpMethod = "POST"
        request.setValue("application/json", forHTTPHeaderField: "Content-Type")
        request.httpBody = try? JSONSerialization.data(withJSONObject: [
            "activationCode": activationCode,
            "publicKey": key.publicKeyPEM,
        ])

        let data: Data
        let response: URLResponse
        do {
            (data, response) = try await URLSession.shared.data(for: request)
        } catch {
            throw .network
        }
        let status = (response as? HTTPURLResponse)?.statusCode ?? 0
        if status == 422, (try? JSONDecoder().decode(ActivationError.self, from: data))?.error == 498 {
            throw .invalidActivationCode
        }
        guard (200 ..< 300).contains(status) else { throw .network }

        let salt = Data((0 ..< 16).map { _ in UInt8.random(in: .min ... .max) })
        save(WalletRecord(
            keyData: key.data,
            secureEnclave: key.isSecureEnclave,
            pinSalt: salt,
            pinHash: Self.hash(pin, salt: salt),
            failedAttempts: 0,
            locked: false,
            biometry: enableBiometry
        ))
    }

    func sign(url: String, body: [String: Any], credential: ScaCredential) async throws(ScaError) -> String {
        switch credential {
        case .pin(let pin):
            try checkPin(pin)
        case .biometry:
            try await authenticateWithBiometry()
        }
        guard let record = load(), let key = try? SigningKey(data: record.keyData, secureEnclave: record.secureEnclave) else {
            throw .noWallet
        }

        let header = Self.base64URL(Data(#"{"alg":"ES256","typ":"JWT"}"#.utf8))
        guard let payloadData = try? JSONSerialization.data(withJSONObject: ["url": url, "body": body], options: [.sortedKeys]) else {
            throw .cancelled
        }
        let signingInput = header + "." + Self.base64URL(payloadData)
        guard let signature = try? key.sign(Data(signingInput.utf8)) else { throw .noWallet }

        return signingInput + "." + Self.base64URL(signature)
    }

    func checkPin(_ pin: String) throws(ScaError) {
        guard var record = load() else { throw .noWallet }
        guard !record.locked else { throw .walletLocked }

        if Self.hash(pin, salt: record.pinSalt) == record.pinHash {
            record.failedAttempts = 0
            save(record)
            return
        }

        record.failedAttempts += 1
        record.locked = record.failedAttempts >= Self.maxPinAttempts
        save(record)
        throw record.locked ? .pinAttemptsExhausted : .wrongPin(remainingAttempts: Self.maxPinAttempts - record.failedAttempts)
    }

    func changePin(to newPin: String) throws(ScaError) {
        guard var record = load() else { throw .noWallet }
        guard !record.locked else { throw .walletLocked }
        record.pinHash = Self.hash(newPin, salt: record.pinSalt)
        save(record)
    }

    func reset() {
        SecItemDelete(Self.keychainQuery as CFDictionary)
    }

    private func authenticateWithBiometry() async throws(ScaError) {
        guard let record = load() else { throw .noWallet }
        guard !record.locked else { throw .walletLocked }

        let context = LAContext()
        context.localizedFallbackTitle = "Utiliser le code"
        do {
            try await context.evaluatePolicy(.deviceOwnerAuthenticationWithBiometrics, localizedReason: "Valider l'opération")
        } catch let error as LAError where error.code == .userCancel || error.code == .appCancel || error.code == .systemCancel {
            throw .cancelled
        } catch {
            throw .biometryFallback
        }
    }

    // MARK: - Stockage

    private static let keychainQuery: [String: Any] = [
        kSecClass as String: kSecClassGenericPassword,
        kSecAttrService as String: "net.technao.nevertime.sca",
        kSecAttrAccount as String: "wallet",
    ]

    private func load() -> WalletRecord? {
        var query = Self.keychainQuery
        query[kSecReturnData as String] = true
        var result: AnyObject?
        guard SecItemCopyMatching(query as CFDictionary, &result) == errSecSuccess, let data = result as? Data else {
            return nil
        }
        return try? JSONDecoder().decode(WalletRecord.self, from: data)
    }

    private func save(_ record: WalletRecord) {
        guard let data = try? JSONEncoder().encode(record) else { return }
        reset()
        var query = Self.keychainQuery
        query[kSecValueData as String] = data
        query[kSecAttrAccessible as String] = kSecAttrAccessibleWhenUnlockedThisDeviceOnly
        SecItemAdd(query as CFDictionary, nil)
    }

    private static func hash(_ pin: String, salt: Data) -> Data {
        Data(SHA256.hash(data: salt + Data(pin.utf8)))
    }

    private static func base64URL(_ data: Data) -> String {
        data.base64EncodedString()
            .replacingOccurrences(of: "+", with: "-")
            .replacingOccurrences(of: "/", with: "_")
            .replacingOccurrences(of: "=", with: "")
    }
}

/// Clé de signature P-256, matérielle (Secure Enclave) ou logicielle (simulateur).
private enum SigningKey {
    case secureEnclave(SecureEnclave.P256.Signing.PrivateKey)
    case software(P256.Signing.PrivateKey)

    static func generate() throws -> SigningKey {
        SecureEnclave.isAvailable ? .secureEnclave(try SecureEnclave.P256.Signing.PrivateKey()) : .software(P256.Signing.PrivateKey())
    }

    init(data: Data, secureEnclave: Bool) throws {
        self = secureEnclave
            ? .secureEnclave(try SecureEnclave.P256.Signing.PrivateKey(dataRepresentation: data))
            : .software(try P256.Signing.PrivateKey(rawRepresentation: data))
    }

    var isSecureEnclave: Bool {
        if case .secureEnclave = self { return true }
        return false
    }

    var data: Data {
        switch self {
        case .secureEnclave(let key): key.dataRepresentation
        case .software(let key): key.rawRepresentation
        }
    }

    var publicKeyPEM: String {
        switch self {
        case .secureEnclave(let key): key.publicKey.pemRepresentation
        case .software(let key): key.publicKey.pemRepresentation
        }
    }

    /// Signature brute r‖s (64 octets), format attendu par JWS.
    func sign(_ data: Data) throws -> Data {
        switch self {
        case .secureEnclave(let key): try key.signature(for: data).rawRepresentation
        case .software(let key): try key.signature(for: data).rawRepresentation
        }
    }
}
