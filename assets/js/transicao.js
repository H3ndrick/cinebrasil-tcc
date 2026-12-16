// Tela de sucesso com o check depois das ações e esqueleto enquanto a próxima página carrega.
(() => {
    let espera, desistir;
    const limpar = () => {
        clearTimeout(espera);
        clearTimeout(desistir);
        document.querySelectorAll('.tela-sucesso, .esqueleto').forEach(el => el.remove());
    };
    // voltar pelo histórico pode trazer a página congelada (bfcache) com a tela por cima
    addEventListener('pageshow', limpar);
    addEventListener('pagehide', limpar);

    // sucesso('Publicado!') some sozinho; sucesso('Salvo', () => location.assign(...)) fica até a outra página chegar
    window.sucesso = (mensagem, depois) => {
        limpar();
        const tela = document.createElement('div');
        tela.className = 'tela-sucesso';
        tela.setAttribute('role', 'status');
        tela.innerHTML = '<span class="excluir-icone" data-tipo="sucesso"><i class="bi bi-check-lg"></i></span><p></p>';
        tela.querySelector('p').textContent = mensagem;
        document.body.append(tela);
        if (depois) setTimeout(depois, 900);
        desistir = setTimeout(limpar, depois ? 8000 : 1200);
    };

    // só para outra página do site; a demora de 150ms evita piscar quando ela vem na hora
    window.navegando = destino => {
        const url = new URL(destino, location.href);
        if (url.origin !== location.origin || (url.hash && url.pathname === location.pathname && url.search === location.search)) return;
        limpar();
        espera = setTimeout(() => {
            const tela = document.createElement('div');
            tela.className = 'esqueleto';
            tela.setAttribute('aria-hidden', 'true');
            tela.style.top = Math.max(0, document.getElementById('siteHeader')?.getBoundingClientRect().bottom || 0) + 'px';
            tela.innerHTML = '<div class="container"><i class="esq-titulo"></i>'
                + '<div class="esq-card"><i class="esq-foto"></i><span><i></i><i></i><i></i></span></div>'.repeat(4) + '</div>';
            document.body.append(tela);
        }, 150);
        desistir = setTimeout(limpar, 8000); // download ou navegação cancelada: não prende a tela
    };

    // em window: roda depois dos tratadores da página, então defaultPrevented já está decidido
    addEventListener('click', e => {
        const a = e.target.closest?.('a[href]');
        if (!a || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey
            || (a.target && a.target !== '_self') || a.hasAttribute('download') || a.getAttribute('href').startsWith('#')) return;
        navegando(a.href);
    });
    addEventListener('submit', e => { if (!e.defaultPrevented && !e.target.target) navegando(e.target.action); });
})();
