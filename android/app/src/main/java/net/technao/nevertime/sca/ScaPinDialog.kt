package net.technao.nevertime.sca

import android.content.Context
import android.graphics.Color
import android.text.InputFilter
import android.text.InputType
import android.view.Gravity
import android.widget.LinearLayout
import android.widget.TextView
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.widget.SwitchCompat
import androidx.core.widget.doAfterTextChanged
import com.google.android.material.dialog.MaterialAlertDialogBuilder
import com.google.android.material.textfield.TextInputEditText
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.launch

/** Saisie native du PIN (6 chiffres) : le PIN ne quitte jamais ce dialogue pour le web. */
object ScaPinDialog {
    /** Renvoie un message d'erreur à afficher, ou `null` si le dialogue peut se fermer. */
    fun show(
        context: Context,
        scope: CoroutineScope,
        title: String,
        message: String,
        offersBiometry: Boolean = false,
        onSubmit: suspend (pin: String, enableBiometry: Boolean) -> String?,
        onCancel: () -> Unit,
    ) {
        val padding = (24 * context.resources.displayMetrics.density).toInt()
        val field = TextInputEditText(context).apply {
            inputType = InputType.TYPE_CLASS_NUMBER or InputType.TYPE_NUMBER_VARIATION_PASSWORD
            filters = arrayOf(InputFilter.LengthFilter(6))
            gravity = Gravity.CENTER
            textSize = 28f
            hint = "••••••"
            contentDescription = "sca-pin-field"
        }
        val error = TextView(context).apply { setTextColor(Color.RED) }
        val biometry = SwitchCompat(context).apply { text = "Activer l'empreinte digitale" }
        val content = LinearLayout(context).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(padding, padding / 2, padding, 0)
            addView(field)
            addView(error)
            if (offersBiometry) addView(biometry)
        }

        val dialog = MaterialAlertDialogBuilder(context)
            .setTitle(title)
            .setMessage(message)
            .setView(content)
            .setCancelable(false)
            .setPositiveButton("Valider", null)
            .setNegativeButton("Annuler") { _, _ -> onCancel() }
            .show()

        val confirm = dialog.getButton(AlertDialog.BUTTON_POSITIVE)
        confirm.isEnabled = false
        field.doAfterTextChanged { confirm.isEnabled = it?.length == 6 }
        confirm.setOnClickListener {
            val pin = field.text.toString()
            confirm.isEnabled = false
            scope.launch {
                val failure = onSubmit(pin, biometry.isChecked)
                if (failure == null) {
                    dialog.dismiss()
                } else {
                    error.text = failure
                    field.text = null
                }
            }
        }
    }
}
