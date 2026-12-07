package net.technao.nevertime.sca

import android.content.Context
import android.security.keystore.KeyGenParameterSpec
import android.security.keystore.KeyProperties
import android.util.Base64
import androidx.biometric.BiometricManager
import androidx.biometric.BiometricManager.Authenticators.BIOMETRIC_STRONG
import androidx.biometric.BiometricPrompt
import androidx.core.content.ContextCompat
import androidx.core.content.edit
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.suspendCancellableCoroutine
import kotlinx.coroutines.withContext
import org.json.JSONObject
import java.net.HttpURLConnection
import java.net.URL
import java.security.KeyPairGenerator
import java.security.KeyStore
import java.security.MessageDigest
import java.security.PrivateKey
import java.security.SecureRandom
import java.security.Signature
import java.security.spec.ECGenParameterSpec
import kotlin.coroutines.resume
import kotlin.coroutines.resumeWithException

/**
 * Faux SDK SCA (POC story 002) : imite le SDK Treezor avec une vraie clé P-256
 * dans l'AndroidKeyStore.
 */
class FakeScaSdk(private val context: Context) : ScaSdk {
    private val prefs = context.getSharedPreferences("sca_wallet", Context.MODE_PRIVATE)

    override val state: ScaWalletState
        get() = when {
            !prefs.contains(PIN_HASH) -> ScaWalletState.None
            prefs.getBoolean(LOCKED, false) -> ScaWalletState.Locked
            else -> ScaWalletState.Active(prefs.getBoolean(BIOMETRY, false))
        }

    override val canUseBiometry: Boolean
        get() = BiometricManager.from(context).canAuthenticate(BIOMETRIC_STRONG) == BiometricManager.BIOMETRIC_SUCCESS

    override suspend fun provision(activationCode: String, activationUrl: String, pin: String, enableBiometry: Boolean) {
        reset()
        val publicKey = generateKey()
        val payload = JSONObject().put("activationCode", activationCode).put("publicKey", publicKey).toString()

        val (status, response) = withContext(Dispatchers.IO) {
            try {
                val connection = URL(activationUrl).openConnection() as HttpURLConnection
                connection.requestMethod = "POST"
                connection.doOutput = true
                connection.setRequestProperty("Content-Type", "application/json")
                connection.outputStream.use { it.write(payload.toByteArray()) }
                val code = connection.responseCode
                val stream = if (code < 400) connection.inputStream else connection.errorStream
                code to (stream?.bufferedReader()?.use { it.readText() } ?: "")
            } catch (_: Exception) {
                null
            }
        } ?: run {
            reset()
            throw ScaException.Network()
        }

        if (status == 422 && runCatching { JSONObject(response).getInt("error") }.getOrNull() == 498) {
            reset()
            throw ScaException.InvalidActivationCode()
        }
        if (status !in 200..299) {
            reset()
            throw ScaException.Network()
        }

        val salt = ByteArray(16).also { SecureRandom().nextBytes(it) }
        prefs.edit {
            putString(PIN_SALT, salt.encode())
            putString(PIN_HASH, hash(pin, salt))
            putInt(FAILED_ATTEMPTS, 0)
            putBoolean(LOCKED, false)
            putBoolean(BIOMETRY, enableBiometry)
        }
    }

    override suspend fun sign(url: String, body: JSONObject, credential: ScaCredential): String {
        when (credential) {
            is ScaCredential.Pin -> checkPin(credential.pin)
            is ScaCredential.Biometry -> authenticateWithBiometry(credential)
        }
        val key = keyStore().getKey(KEY_ALIAS, null) as? PrivateKey ?: throw ScaException.NoWallet()

        val header = """{"alg":"ES256","typ":"JWT"}""".toByteArray().base64Url()
        val payload = JSONObject().put("url", url).put("body", body).toString().toByteArray().base64Url()
        val signingInput = "$header.$payload"
        val der = Signature.getInstance("SHA256withECDSA").run {
            initSign(key)
            update(signingInput.toByteArray())
            sign()
        }

        return "$signingInput.${derToRaw(der).base64Url()}"
    }

    override fun checkPin(pin: String) {
        when (state) {
            ScaWalletState.None -> throw ScaException.NoWallet()
            ScaWalletState.Locked -> throw ScaException.WalletLocked()
            is ScaWalletState.Active -> Unit
        }
        val salt = prefs.getString(PIN_SALT, null)!!.decode()
        if (hash(pin, salt) == prefs.getString(PIN_HASH, null)) {
            prefs.edit { putInt(FAILED_ATTEMPTS, 0) }
            return
        }

        val failed = prefs.getInt(FAILED_ATTEMPTS, 0) + 1
        val locked = failed >= MAX_PIN_ATTEMPTS
        prefs.edit {
            putInt(FAILED_ATTEMPTS, failed)
            putBoolean(LOCKED, locked)
        }
        throw if (locked) ScaException.PinAttemptsExhausted() else ScaException.WrongPin(MAX_PIN_ATTEMPTS - failed)
    }

    override fun changePin(newPin: String) {
        when (state) {
            ScaWalletState.None -> throw ScaException.NoWallet()
            ScaWalletState.Locked -> throw ScaException.WalletLocked()
            is ScaWalletState.Active -> Unit
        }
        val salt = prefs.getString(PIN_SALT, null)!!.decode()
        prefs.edit { putString(PIN_HASH, hash(newPin, salt)) }
    }

    override fun reset() {
        prefs.edit { clear() }
        keyStore().deleteEntry(KEY_ALIAS)
    }

    private suspend fun authenticateWithBiometry(credential: ScaCredential.Biometry) {
        if (state == ScaWalletState.Locked) throw ScaException.WalletLocked()

        suspendCancellableCoroutine { continuation ->
            val prompt = BiometricPrompt(
                credential.activity,
                ContextCompat.getMainExecutor(context),
                object : BiometricPrompt.AuthenticationCallback() {
                    override fun onAuthenticationSucceeded(result: BiometricPrompt.AuthenticationResult) {
                        continuation.resume(Unit)
                    }

                    override fun onAuthenticationError(errorCode: Int, errString: CharSequence) {
                        val error = when (errorCode) {
                            BiometricPrompt.ERROR_USER_CANCELED, BiometricPrompt.ERROR_CANCELED -> ScaException.Cancelled()
                            else -> ScaException.BiometryFallback()
                        }
                        continuation.resumeWithException(error)
                    }
                },
            )
            prompt.authenticate(
                BiometricPrompt.PromptInfo.Builder()
                    .setTitle("Valider l'opération")
                    .setNegativeButtonText("Utiliser le code")
                    .setAllowedAuthenticators(BIOMETRIC_STRONG)
                    .build(),
            )
        }
    }

    private fun generateKey(): String {
        val generator = KeyPairGenerator.getInstance(KeyProperties.KEY_ALGORITHM_EC, KEYSTORE)
        generator.initialize(
            KeyGenParameterSpec.Builder(KEY_ALIAS, KeyProperties.PURPOSE_SIGN)
                .setAlgorithmParameterSpec(ECGenParameterSpec("secp256r1"))
                .setDigests(KeyProperties.DIGEST_SHA256)
                .build(),
        )
        val encoded = Base64.encodeToString(generator.generateKeyPair().public.encoded, Base64.NO_WRAP)
        return "-----BEGIN PUBLIC KEY-----\n${encoded.chunked(64).joinToString("\n")}\n-----END PUBLIC KEY-----\n"
    }

    private fun keyStore() = KeyStore.getInstance(KEYSTORE).apply { load(null) }

    private fun hash(pin: String, salt: ByteArray) =
        MessageDigest.getInstance("SHA-256").digest(salt + pin.toByteArray()).encode()

    private fun ByteArray.encode() = Base64.encodeToString(this, Base64.NO_WRAP)

    private fun String.decode() = Base64.decode(this, Base64.NO_WRAP)

    private fun ByteArray.base64Url() = Base64.encodeToString(this, Base64.URL_SAFE or Base64.NO_WRAP or Base64.NO_PADDING)

    /** Android produit une SEQUENCE DER ; JWS attend r‖s sur 2 × 32 octets. */
    private fun derToRaw(der: ByteArray): ByteArray {
        var offset = 2
        val raw = ByteArray(64)
        for (i in 0..1) {
            val length = der[offset + 1].toInt()
            val integer = der.copyOfRange(offset + 2, offset + 2 + length).dropWhile { it == 0.toByte() }.toByteArray()
            integer.copyInto(raw, destinationOffset = i * 32 + (32 - integer.size))
            offset += 2 + length
        }
        return raw
    }

    private companion object {
        const val KEYSTORE = "AndroidKeyStore"
        const val KEY_ALIAS = "sca_wallet_key"
        const val MAX_PIN_ATTEMPTS = 3
        const val PIN_SALT = "pin_salt"
        const val PIN_HASH = "pin_hash"
        const val FAILED_ATTEMPTS = "failed_attempts"
        const val LOCKED = "locked"
        const val BIOMETRY = "biometry"
    }
}
