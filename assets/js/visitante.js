// Só para visitante (sem login): o que exige conta leva ao login, que depois volta para cá.
// O destino é conferido no servidor (destinoAposLogin); os endpoints ws/ continuam exigindo login.
(() => {
    const ACAO = '.voto, [data-seguir], [data-denunciar], [data-bloquear], [data-pedido-comunidade], #btnEntrarComunidade, [data-favoritar]';
    const login = () => 'login.php?volta=' + encodeURIComponent((document.querySelector('meta[name=pagina-php]')?.content || 'index.php') + location.hash);

    // na captura: roda antes dos tratadores da página, que chamariam o endpoint
    document.addEventListener('click', e => {
        const link = e.target.closest('a[href="login.php"]');
        // "Entrar", "Entre para salvar"...: segue o link já com a volta; na própria tela de login, mantém a que veio
        if (link) return link.href = /^login(\.php)?($|\?)/.test(document.querySelector('meta[name=pagina-php]')?.content || '') ? 'login.php' + location.search : login();
        if (!e.target.closest(ACAO)) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        location.assign(login());
    }, true);
})();
