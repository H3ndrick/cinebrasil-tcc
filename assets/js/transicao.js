// Pop-up de sucesso ou erro depois das ações e esqueleto enquanto a próxima página carrega.
(() => {
    let espera, desistir, fechar;
    const limpar = () => {
        clearTimeout(espera);
        clearTimeout(desistir);
        clearTimeout(fechar);
        document.querySelectorAll('.toast-acao, .esqueleto').forEach(el => el.remove());
    };

    // um pop-up por vez; a saída é uma classe (a animação é só CSS, e some sozinha com prefers-reduced-motion)
    const toast = (tipo, mensagem, ms) => {
        document.querySelectorAll('.toast-acao').forEach(el => el.remove());
        clearTimeout(fechar);
        // região viva fixa no body: o leitor de tela anuncia o que entra nela
        let regiao = document.getElementById('toastRegiao');
        if (!regiao) {
            regiao = document.createElement('div');
            regiao.id = 'toastRegiao';
            regiao.className = 'toast-regiao';
            regiao.setAttribute('aria-live', 'polite');
            document.body.append(regiao);
        }
        const el = document.createElement('div');
        el.className = `toast-acao toast-${tipo}`;
        if (tipo === 'erro') el.setAttribute('role', 'alert');
        el.innerHTML = `<span class="toast-icone"><i class="bi bi-${tipo === 'erro' ? 'x-lg' : 'check-lg'}"></i></span><p></p>`;
        el.querySelector('p').textContent = mensagem;
        el.style.setProperty('--tempo', `${ms}ms`); // barra que mostra quanto falta para sumir
        regiao.append(el);
        fechar = setTimeout(() => { el.classList.add('saindo'); setTimeout(() => el.remove(), 300); }, ms);
    };
    // voltar pelo histórico pode trazer a página congelada (bfcache) com a tela por cima
    addEventListener('pageshow', limpar);
    addEventListener('pagehide', limpar);

    // sucesso('Publicado!') some sozinho; sucesso('Salvo', () => location.assign(...)) fica até a outra página chegar
    window.sucesso = (mensagem, depois) => {
        toast('sucesso', mensagem, depois ? 8000 : 3200);
        if (depois) setTimeout(depois, 900);
    };

    // erro de uma ação assíncrona (no lugar do alert)
    // erro de rede do navegador vem em inglês ("Failed to fetch"): vira texto nosso
    window.falhou = mensagem => toast('erro', !mensagem || /failed to fetch|networkerror|load failed/i.test(mensagem) ? 'Não foi possível concluir agora. Confira a conexão.' : mensagem, 5500);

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
    // o pôster clicado se transforma no pôster da página do filme (view transition entre páginas, style.css).
    // O nome entra só na hora da troca: dois elementos com o mesmo nome cancelariam a transição
    let poster;
    addEventListener('click', e => { poster = e.target.closest?.('.poster-container, .feed-filme, .review-poster')?.querySelector('img'); }, true);
    addEventListener('pageswap', async e => {
        const destino = e.activation?.entry?.url;
        if (!e.viewTransition || !poster || !destino || !/\/filme(\.php|\/)/.test(new URL(destino).pathname)) return;
        const img = poster;
        img.style.viewTransitionName = 'poster';
        await e.viewTransition.finished.catch(() => {});
        img.style.viewTransitionName = '';
    });
    addEventListener('submit', e => { if (!e.defaultPrevented && !e.target.target) navegando(e.target.action); });
})();
