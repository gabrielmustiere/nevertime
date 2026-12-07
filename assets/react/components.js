import { createElement, lazy, Suspense } from 'react';

// Composants React chargés à la demande (ADR-0005) : ReactDOM, le composant et ses libs ne sont
// téléchargés que sur une page qui en monte un. Le JS vient de assets/react/src, compilé par Babel
// dans assets/react/build/ : chaque nouveau composant s'ajoute ici.
const lazyComponent = (load) => {
    const Component = lazy(load);

    return (props) => createElement(Suspense, { fallback: null }, createElement(Component, props));
};

export const components = {
    AccountTransactions: lazyComponent(() => import('./build/AccountTransactions.js')),
};
