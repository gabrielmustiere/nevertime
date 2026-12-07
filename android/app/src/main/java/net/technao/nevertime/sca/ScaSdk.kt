package net.technao.nevertime.sca

import androidx.fragment.app.FragmentActivity
import org.json.JSONObject

/**
 * Contrat du SDK SCA vu par l'app (POC story 002, ADR-0004).
 *
 * [FakeScaSdk] l'implémente pour le POC ; le SDK Treezor réel le remplacera
 * sans toucher au bridge component ni au web.
 */
interface ScaSdk {
    val state: ScaWalletState
    val canUseBiometry: Boolean

    /** Crée la clé, enregistre le PIN et provisionne le wallet auprès du serveur d'activation. */
    suspend fun provision(activationCode: String, activationUrl: String, pin: String, enableBiometry: Boolean)

    /** Signe `{url, body}` en JWS ES256 après authentification locale. */
    suspend fun sign(url: String, body: JSONObject, credential: ScaCredential): String

    fun checkPin(pin: String)
    fun changePin(newPin: String)
    fun reset()
}

sealed interface ScaWalletState {
    data object None : ScaWalletState
    data class Active(val biometryEnabled: Boolean) : ScaWalletState
    data object Locked : ScaWalletState
}

sealed interface ScaCredential {
    data class Pin(val pin: String) : ScaCredential
    data class Biometry(val activity: FragmentActivity) : ScaCredential
}

/** Erreurs du SDK ; [bridgeCode] est renvoyé au web (codes Treezor quand ils existent). */
sealed class ScaException(val bridgeCode: Any) : Exception() {
    class WrongPin(val remainingAttempts: Int) : ScaException(499)
    class BiometryFallback : ScaException(499)
    class PinAttemptsExhausted : ScaException(405)
    class WalletLocked : ScaException(423)
    class InvalidActivationCode : ScaException(498)
    class Cancelled : ScaException(499)
    class Network : ScaException("network")
    class NoWallet : ScaException("no_wallet")
}
