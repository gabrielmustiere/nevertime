import { BridgeComponent } from '@hotwired/hotwire-native-bridge';

/**
 * Bridge component « sca » (POC story 002, ADR-0004).
 *
 * La page déclenche, le natif exécute via le SDK SCA (faux SDK pour le POC) :
 *   enroll {activationCode, activationUrl} → {ok} | {error}
 *   sign {url, body}                       → {jws} | {error}
 *   changePin                              → {ok} | {error}
 *   reset                                  → {ok}
 * Le PIN est saisi en natif et ne transite jamais par ce contrôleur.
 */
const ERRORS = {
    405: 'PIN incorrect trop de fois : le wallet est verrouillé (405).',
    423: 'Wallet verrouillé : supprimez-le puis réactivez-le (423).',
    498: 'Code d\'activation invalide, expiré ou déjà utilisé (498).',
    499: 'Opération annulée (499).',
    network: 'Serveur d\'activation injoignable depuis l\'app.',
    no_wallet: 'Aucun wallet sur cet appareil : activez-le d\'abord.',
};

export default class extends BridgeComponent {
    static component = 'sca';
    static targets = ['unavailable', 'actions', 'wallet', 'status', 'log'];
    static values = { createUrl: String, deleteUrl: String, transferUrl: String, transfer: Object };

    connect() {
        super.connect();
        this.unavailableTarget.hidden = this.enabled;
        this.actionsTarget.hidden = !this.enabled;
    }

    async enroll() {
        this.setStatus('Création du wallet…', 'pending');
        const created = await this.request('POST', this.createUrlValue);
        if (!created.ok) {
            return this.setStatus('Création du wallet refusée par le serveur.', 'ko');
        }
        const { activationCode, activationUrl } = await created.json();
        this.walletTarget.textContent = 'Activation en attente.';

        const reply = await this.ask('enroll', { activationCode, activationUrl });
        if (this.failed(reply)) {
            return;
        }
        this.walletTarget.textContent = 'Wallet actif.';
        this.setStatus('Wallet activé sur cet appareil.', 'ok');
    }

    sign() {
        return this.signTransfer(this.transferValue);
    }

    signTampered() {
        return this.signTransfer({ ...this.transferValue, amount: '9999.00' });
    }

    async signTransfer(submittedBody) {
        this.setStatus('Signature en attente sur l\'app…', 'pending');
        const reply = await this.ask('sign', { url: this.transferUrlValue, body: this.transferValue });
        if (this.failed(reply)) {
            return;
        }

        const response = await this.request('POST', this.transferUrlValue, { body: submittedBody, sca: reply.jws });
        const result = await response.json();
        this.appendLog(`serveur ← ${response.status}`, result);
        if (response.ok) {
            this.setStatus('Virement accepté : preuve SCA vérifiée.', 'ok');
        } else {
            this.setStatus(`Virement refusé : ${result.error ?? response.status}`, 'ko');
        }
    }

    async changePin() {
        this.setStatus('Changement de PIN en cours sur l\'app…', 'pending');
        const reply = await this.ask('changePin');
        if (!this.failed(reply)) {
            this.setStatus('PIN modifié.', 'ok');
        }
    }

    async reset() {
        await this.ask('reset');
        await this.request('DELETE', this.deleteUrlValue);
        this.walletTarget.textContent = 'Aucun wallet.';
        this.setStatus('Wallet supprimé sur l\'appareil et côté serveur.', 'ok');
    }

    ask(event, data = {}) {
        this.appendLog(`→ ${event}`, data);
        return new Promise((resolve) => {
            this.send(event, data, (message) => {
                this.appendLog(`← ${event}`, message.data);
                resolve(message.data);
            });
        });
    }

    failed(reply) {
        if (reply?.error === undefined) {
            return false;
        }
        this.setStatus(ERRORS[reply.error] ?? `Erreur ${reply.error}`, 'ko');
        return true;
    }

    request(method, url, payload = {}) {
        return fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(payload),
        });
    }

    setStatus(message, state) {
        this.statusTarget.textContent = message;
        this.statusTarget.dataset.state = state;
    }

    appendLog(label, payload) {
        if (this.logTarget.dataset.started === undefined) {
            this.logTarget.replaceChildren();
            this.logTarget.dataset.started = '';
        }
        const entry = document.createElement('div');
        entry.className = 'border-b border-gray-700 py-2 last:border-0';
        const title = document.createElement('p');
        title.className = 'text-sky-400';
        title.textContent = label;
        const body = document.createElement('pre');
        body.className = 'whitespace-pre-wrap break-all';
        body.textContent = JSON.stringify(payload, null, 2);
        entry.append(title, body);
        this.logTarget.prepend(entry);
    }
}
