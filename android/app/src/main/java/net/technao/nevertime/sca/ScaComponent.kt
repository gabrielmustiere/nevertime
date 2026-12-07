package net.technao.nevertime.sca

import androidx.lifecycle.lifecycleScope
import dev.hotwire.core.bridge.BridgeComponent
import dev.hotwire.core.bridge.BridgeDelegate
import dev.hotwire.core.bridge.Message
import dev.hotwire.navigation.destinations.HotwireDestination
import kotlinx.coroutines.launch
import kotlinx.coroutines.suspendCancellableCoroutine
import org.json.JSONObject
import kotlin.coroutines.resume

/**
 * Bridge component « sca » (POC story 002, ADR-0004) : la page web déclenche,
 * le natif affiche récapitulatif et PIN puis délègue au [ScaSdk].
 * Contrat des messages : voir `assets/controllers/bridge/sca_controller.js`.
 */
class ScaComponent(
    name: String,
    private val bridgeDelegate: BridgeDelegate<HotwireDestination>,
) : BridgeComponent<HotwireDestination>(name, bridgeDelegate) {

    private val fragment get() = bridgeDelegate.destination.fragment
    private val sdk: ScaSdk by lazy { FakeScaSdk(fragment.requireContext().applicationContext) }

    override fun onReceive(message: Message) {
        val data = runCatching { JSONObject(message.jsonData) }.getOrDefault(JSONObject())
        fragment.lifecycleScope.launch {
            val result = when (message.event) {
                "enroll" -> enroll(data)
                "sign" -> sign(data)
                "changePin" -> changePin()
                "reset" -> {
                    sdk.reset()
                    ok()
                }
                else -> return@launch
            }
            replyTo(message.event, result.toString())
        }
    }

    private suspend fun enroll(data: JSONObject): JSONObject {
        val code = data.optString("activationCode").ifEmpty { return failure(ScaException.InvalidActivationCode()) }
        val url = data.optString("activationUrl").ifEmpty { return failure(ScaException.InvalidActivationCode()) }

        return suspendCancellableCoroutine { continuation ->
            ScaPinDialog.show(
                context = fragment.requireContext(),
                scope = fragment.lifecycleScope,
                title = "Activer le wallet",
                message = "Choisissez un code secret à 6 chiffres.",
                offersBiometry = sdk.canUseBiometry,
                onSubmit = { pin, biometry ->
                    val result = try {
                        sdk.provision(code, url, pin, biometry)
                        ok()
                    } catch (error: ScaException) {
                        failure(error)
                    }
                    continuation.resume(result)
                    null
                },
                onCancel = { continuation.resume(failure(ScaException.Cancelled())) },
            )
        }
    }

    private suspend fun sign(data: JSONObject): JSONObject {
        val url = data.optString("url")
        val body = data.optJSONObject("body") ?: return failure(ScaException.Cancelled())
        val state = when (val current = sdk.state) {
            ScaWalletState.None -> return failure(ScaException.NoWallet())
            ScaWalletState.Locked -> return failure(ScaException.WalletLocked())
            is ScaWalletState.Active -> current
        }
        if (!confirmRecap(body)) return failure(ScaException.Cancelled())

        if (state.biometryEnabled) {
            try {
                return jws(sdk.sign(url, body, ScaCredential.Biometry(fragment.requireActivity())))
            } catch (_: ScaException.BiometryFallback) {
                // L'utilisateur a choisi le code secret : on enchaîne sur la saisie du PIN.
            } catch (error: ScaException) {
                return failure(error)
            }
        }

        return suspendCancellableCoroutine { continuation ->
            ScaPinDialog.show(
                context = fragment.requireContext(),
                scope = fragment.lifecycleScope,
                title = "Code secret",
                message = "Saisissez votre code pour signer le virement.",
                onSubmit = { pin, _ ->
                    try {
                        continuation.resume(jws(sdk.sign(url, body, ScaCredential.Pin(pin))))
                        null
                    } catch (error: ScaException.WrongPin) {
                        "Code incorrect. ${error.remainingAttempts} essai(s) restant(s)."
                    } catch (error: ScaException) {
                        continuation.resume(failure(error))
                        null
                    }
                },
                onCancel = { continuation.resume(failure(ScaException.Cancelled())) },
            )
        }
    }

    private suspend fun changePin(): JSONObject {
        when (sdk.state) {
            ScaWalletState.None -> return failure(ScaException.NoWallet())
            ScaWalletState.Locked -> return failure(ScaException.WalletLocked())
            is ScaWalletState.Active -> Unit
        }

        return suspendCancellableCoroutine { continuation ->
            ScaPinDialog.show(
                context = fragment.requireContext(),
                scope = fragment.lifecycleScope,
                title = "Code actuel",
                message = "Saisissez votre code actuel.",
                onSubmit = { pin, _ ->
                    try {
                        sdk.checkPin(pin)
                        askNewPin { continuation.resume(it) }
                        null
                    } catch (error: ScaException.WrongPin) {
                        "Code incorrect. ${error.remainingAttempts} essai(s) restant(s)."
                    } catch (error: ScaException) {
                        continuation.resume(failure(error))
                        null
                    }
                },
                onCancel = { continuation.resume(failure(ScaException.Cancelled())) },
            )
        }
    }

    private fun askNewPin(done: (JSONObject) -> Unit) {
        ScaPinDialog.show(
            context = fragment.requireContext(),
            scope = fragment.lifecycleScope,
            title = "Nouveau code",
            message = "Choisissez votre nouveau code à 6 chiffres.",
            onSubmit = { pin, _ ->
                done(
                    try {
                        sdk.changePin(pin)
                        ok()
                    } catch (error: ScaException) {
                        failure(error)
                    },
                )
                null
            },
            onCancel = { done(failure(ScaException.Cancelled())) },
        )
    }

    private suspend fun confirmRecap(body: JSONObject): Boolean = suspendCancellableCoroutine { continuation ->
        ScaRecapDialog.show(
            context = fragment.requireContext(),
            body = body,
            onConfirm = { continuation.resume(true) },
            onCancel = { continuation.resume(false) },
        )
    }

    private fun ok() = JSONObject().put("ok", true)

    private fun jws(value: String) = JSONObject().put("jws", value)

    private fun failure(error: ScaException) = JSONObject().put("error", error.bridgeCode)
}
