package net.technao.nevertime.sca

import android.content.Context
import com.google.android.material.dialog.MaterialAlertDialogBuilder
import org.json.JSONObject

/**
 * Récapitulatif natif de l'opération, construit depuis le `body` qui sera signé
 * (dynamic linking DSP2) : ce qui est affiché est exactement ce qui est signé.
 */
object ScaRecapDialog {
    fun show(context: Context, body: JSONObject, onConfirm: () -> Unit, onCancel: () -> Unit) {
        val beneficiary = body.optJSONObject("beneficiary") ?: JSONObject()
        val recap = buildString {
            appendLine("Montant : ${body.optString("amount", "?")} ${body.optString("currency")}")
            appendLine("Bénéficiaire : ${beneficiary.optString("name", "?")}")
            appendLine("IBAN : ${beneficiary.optString("iban", "?")}")
            append("Libellé : ${body.optString("label")}")
        }

        MaterialAlertDialogBuilder(context)
            .setTitle("Valider le virement")
            .setMessage(recap)
            .setCancelable(false)
            .setPositiveButton("Confirmer") { _, _ -> onConfirm() }
            .setNegativeButton("Annuler") { _, _ -> onCancel() }
            .show()
    }
}
