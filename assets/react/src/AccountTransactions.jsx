import { useEffect, useState } from 'react';
import { format, parseISO } from 'date-fns';
import { fr } from 'date-fns/locale/fr';

const euros = new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' });

// Jour seul (AAAA-MM-JJ) : avec l'heure, la date glisserait selon le fuseau de l'appareil.
const formatDay = (isoDate) => format(parseISO(isoDate.slice(0, 10)), 'EEEE d MMMM yyyy', { locale: fr });

/**
 * POC story 003 : composant React (JSX + lib npm) qui appelle l'API du projet.
 * Session et cookie suffisent (même origine). Une réponse non JSON, comme une redirection
 * vers /login, est traitée comme une erreur. X-Requested-With empêche Symfony de retenir
 * l'URL de l'API comme cible de redirection après login.
 */
export default function AccountTransactions({ endpoint }) {
    const [state, setState] = useState({ status: 'loading', transactions: [] });
    const [reloads, setReloads] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        setState((previous) => ({ ...previous, status: 'loading' }));

        fetch(endpoint, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            signal: controller.signal,
        })
            .then((response) => {
                if (!response.ok || !response.headers.get('Content-Type')?.includes('application/json')) {
                    throw new Error(`Réponse inattendue (HTTP ${response.status})`);
                }

                return response.json();
            })
            .then((transactions) => setState({ status: 'success', transactions }))
            .catch((error) => {
                if (error.name !== 'AbortError') {
                    setState({ status: 'error', transactions: [], error: error.message });
                }
            });

        return () => controller.abort();
    }, [endpoint, reloads]);

    return (
        <section data-test="react-account-transactions" className="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800">
            <div className="flex items-center justify-between">
                <h2 className="font-display text-sm font-semibold uppercase tracking-wider text-slate-400">Opérations</h2>
                <button
                    type="button"
                    data-test="react-reload"
                    onClick={() => setReloads((count) => count + 1)}
                    disabled={state.status === 'loading'}
                    className="rounded-lg px-3 py-1.5 text-sm font-medium text-[#0a2540] ring-1 ring-slate-200 transition hover:bg-slate-50 disabled:opacity-50 dark:text-white dark:ring-slate-700 dark:hover:bg-slate-800"
                >
                    Recharger
                </button>
            </div>

            {state.status === 'loading' && (
                <p data-test="react-loading" className="mt-4 text-sm text-slate-500">Chargement…</p>
            )}

            {state.status === 'error' && (
                <p data-test="react-error" className="mt-4 text-sm text-rose-600">{state.error}</p>
            )}

            {state.status === 'success' && (
                <ul data-test="react-transactions" className="mt-3 divide-y divide-slate-100 dark:divide-slate-800">
                    {state.transactions.map((transaction, index) => (
                        <li key={index} data-test="react-transaction" className="flex items-center justify-between gap-3 py-3">
                            <div className="min-w-0">
                                <p className="truncate text-sm font-medium text-slate-800 dark:text-slate-200">{transaction.label}</p>
                                <p className="text-xs text-slate-400">{formatDay(transaction.date)}</p>
                            </div>
                            <span className={`shrink-0 text-sm font-semibold tabular-nums ${transaction.credit ? 'text-emerald-600' : 'text-slate-900 dark:text-white'}`}>
                                {euros.format(transaction.amountCents / 100)}
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
