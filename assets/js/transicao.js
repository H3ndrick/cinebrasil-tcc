// Movimento do site: pop-ups, esqueleto entre páginas, troca de trechos sem recarregar e animação do que muda na tela.
// Tudo aqui funciona sem View Transitions: a mudança acontece do mesmo jeito, só sem animação.
(() => {
    const parado = matchMedia('(prefers-reduced-motion: reduce)');

    // ---------- animar uma mudança na página ----------
    // animar(() => el.remove(), lista.children): o que está em "itens" desliza até o lugar novo em vez de pular
    const deslizando = new WeakMap();
    let nomeados = [], vez = 0;
    const semNome = () => { nomeados.forEach(el => { el.style.viewTransitionName = ''; if (!el.getAttribute('style')) el.removeAttribute('style'); }); nomeados = []; };
    window.animar = async (mudar, itens = []) => {
        if (parado.matches || document.hidden) return mudar();
        itens = [...itens];
        // no celular quase nenhum card cabe inteiro na tela (e navegador antigo não tem View Transitions): mede antes e depois e anima a diferença
        if (!document.startViewTransition || (innerWidth < 768 && itens.length)) {
            const antes = itens.map(el => [el, el.getBoundingClientRect()]);
            itens.forEach(el => deslizando.get(el)?.cancel()); // reordenar de novo no meio do caminho: parte de onde o item está
            await mudar();
            antes.forEach(([el, a]) => {
                if (!el.isConnected) return;
                const d = el.getBoundingClientRect(), x = a.left - d.left, y = a.top - d.top;
                if ((x || y) && d.top < innerHeight && d.bottom > 0) deslizando.set(el, el.animate([{ translate: `${x}px ${y}px` }, { translate: '0 0' }], { duration: 340, easing: 'cubic-bezier(.2, .8, .2, 1)' }));
            });
            return;
        }
        semNome(); // uma animação nova encerra a anterior
        const minha = ++vez;
        nomeados = itens.filter(el => { // só o que está inteiro na tela, longe do cabeçalho e da barra de baixo
            const r = el.getBoundingClientRect();
            return r.height && r.top > 64 && r.bottom < innerHeight - 64;
        }).slice(0, 24);
        nomeados.forEach((el, i) => { el.style.viewTransitionName = `item-${i}`; });
        const t = document.startViewTransition(mudar);
        t.ready.catch(() => {}); // interrompida por outra: a mudança já valeu
        t.finished.catch(() => {}).then(() => { if (minha === vez) semNome(); });
        await t.updateCallbackDone;
    };
    window.removerSuave = el => animar(() => el.remove(), [...el.parentElement.children]);
    // itens que chegaram do servidor entram em sequência curta
    window.surgir = itens => {
        if (parado.matches) return;
        [...itens].forEach((el, i) => el.animate([{ opacity: 0, translate: '0 12px' }, { opacity: 1, translate: '0 0' }],
            { duration: 320, delay: Math.min(i, 8) * 35, easing: 'cubic-bezier(.2, .8, .2, 1)', fill: 'backwards' }));
    };

    // ---------- atualizar sem recarregar ----------
    // busca esta mesma página e troca só o miolo dos trechos pedidos. O elemento de fora fica, com os eventos dele;
    // quem liga eventos dentro do trecho escuta "partesTrocadas". Se algo não bater, recarrega.
    window.atualizarPartes = async (...seletores) => {
        let doc, pares;
        try {
            const r = await fetch(location.href);
            if (!r.ok || r.redirected) throw new Error();
            doc = new DOMParser().parseFromString(await r.text(), 'text/html');
            pares = seletores.map(s => [document.querySelector(s), doc.querySelector(s)]);
            if (pares.some(([a, n]) => !a || !n)) throw new Error();
        } catch { recarregar(); return null; }
        await animar(() => {
            pares.forEach(([atual, novo]) => {
                atual.replaceChildren(...novo.childNodes);
                novo.hasAttribute('style') ? atual.setAttribute('style', novo.getAttribute('style')) : atual.removeAttribute('style');
            });
            document.dispatchEvent(new Event('partesTrocadas'));
        });
        return doc;
    };
    // quando a página toda muda: troca com transição e volta à mesma rolagem (o reload() do navegador pisca)
    window.recarregar = () => {
        if (location.hash) return location.reload(); // com # o navegador só rolaria até a âncora
        try { sessionStorage.setItem('rolagem', JSON.stringify([location.href, scrollY])); } catch { /* sem armazenamento: abre no topo */ }
        location.replace(location.href);
    };
    try {
        const [url, y] = JSON.parse(sessionStorage.getItem('rolagem') || '[]');
        sessionStorage.removeItem('rolagem');
        if (url === location.href) scrollTo({ top: y, behavior: 'instant' });
    } catch { /* idem */ }

    // ---------- pop-up de sucesso e erro ----------
    let fechar;
    const DESENHO = { sucesso: 'M7 12.5l3.5 3.5L17 9', erro: 'M8 8l8 8M16 8l-8 8' };
    // um por vez; a saída é uma classe (a animação é só CSS, e some sozinha com prefers-reduced-motion)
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
        el.innerHTML = `<svg class="toast-icone" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11"/><path pathLength="1" d="${DESENHO[tipo]}"/></svg><p></p>`;
        el.querySelector('p').textContent = mensagem;
        el.style.setProperty('--tempo', `${ms}ms`); // barra que mostra quanto falta para sumir
        regiao.append(el);
        const sair = () => { el.classList.add('saindo'); setTimeout(() => el.remove(), 260); };
        el.addEventListener('click', sair);
        fechar = setTimeout(sair, ms);
    };
    // sucesso('Publicado!') some sozinho; sucesso('Salvo', () => location.assign(...)) fica até a outra página chegar
    window.sucesso = (mensagem, depois) => {
        toast('sucesso', mensagem, depois ? 8000 : 3200);
        if (depois) setTimeout(depois, 900);
    };
    // erro de uma ação assíncrona (no lugar do alert)
    // erro de rede do navegador vem em inglês ("Failed to fetch"): vira texto nosso
    window.falhou = mensagem => {
        tirarEsqueleto();
        toast('erro', !mensagem || /failed to fetch|networkerror|load failed|json/i.test(mensagem) ? 'Não foi possível concluir agora. Confira a conexão.' : mensagem, 5500);
    };

    // ---------- esqueleto entre páginas ----------
    let espera, desistir;
    const tirarEsqueleto = () => {
        clearTimeout(espera);
        clearTimeout(desistir);
        document.querySelectorAll('.esqueleto').forEach(el => el.remove());
    };
    // a página que chega pergunta (esqueletos.js) se o contorno dela já estava na tela
    const avisarProxima = () => { try { if (document.querySelector('.esqueleto')) sessionStorage.setItem('esqueleto', '1'); } catch { /* sem armazenamento: entra como sempre */ } };
    addEventListener('onpageswap' in window ? 'pageswap' : 'pagehide', avisarProxima);
    // só para outra página do site; a demora de 200ms evita piscar quando ela vem na hora
    window.navegando = destino => {
        const url = new URL(destino, document.baseURI);
        if (url.origin !== location.origin || (url.hash && url.pathname === location.pathname && url.search === location.search)) return;
        tirarEsqueleto();
        espera = setTimeout(() => {
            const tela = document.createElement('div');
            tela.className = 'esqueleto';
            tela.setAttribute('aria-hidden', 'true');
            tela.style.cssText = esqueletoFase();
            // o menu aberto do celular fecha; só depois dá para medir a altura do cabeçalho
            const cabecalho = document.getElementById('siteHeader');
            cabecalho?.querySelector('.navbar-collapse.show')?.classList.remove('show');
            cabecalho?.querySelector('.navbar-toggler')?.setAttribute('aria-expanded', 'false');
            tela.innerHTML = esqueletoDe(url);
            document.body.append(tela);
            tela.style.setProperty('--topo', (cabecalho?.offsetHeight || 0) + 'px'); // depois de entrar: no celular o contorno decide se o cabeçalho aparece (chat)
        }, 200);
        desistir = setTimeout(tirarEsqueleto, 12000); // download ou navegação cancelada: não prende a tela
    };
    // voltar pelo histórico pode trazer a página congelada (bfcache) com a tela por cima
    const limpar = () => { tirarEsqueleto(); document.querySelectorAll('.toast-acao').forEach(el => el.remove()); };
    addEventListener('pageshow', limpar);
    addEventListener('pagehide', limpar);

    // em window: roda depois dos tratadores da página, então defaultPrevented já está decidido
    addEventListener('click', e => {
        const a = e.target.closest?.('a[href]');
        if (!a || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey
            || (a.target && a.target !== '_self') || a.hasAttribute('download') || a.getAttribute('href').startsWith('#')) return;
        // o menu responde no toque, sem esperar a outra página
        const menu = a.closest('.tab-bar, .navbar-nav');
        if (menu && a.matches('.tab-bar a, .nav-link')) {
            const antigo = menu.querySelector('.active')?.getBoundingClientRect();
            menu.querySelectorAll('.active').forEach(x => x.classList.remove('active'));
            a.classList.add('active');
            // barra do celular: a pílula desliza do item antigo até o tocado
            if (antigo && menu.matches('.tab-bar') && !parado.matches) a.animate([{ translate: `${antigo.left - a.getBoundingClientRect().left}px 0` }, { translate: '0 0' }],
                { duration: 320, easing: 'cubic-bezier(.3, 1.2, .5, 1)', pseudoElement: '::before' });
        }
        navegando(a.href);
    });
    addEventListener('submit', e => {
        if (e.defaultPrevented || e.target.target) return;
        const destino = new URL(e.target.getAttribute('action') || location.href, document.baseURI);
        if (e.target.method === 'get') destino.search = new URLSearchParams(new FormData(e.target));
        navegando(destino);
    });

    // o pôster clicado se transforma no pôster da página do filme (view transition entre páginas, style.css).
    // O nome entra só na hora da troca: dois elementos com o mesmo nome cancelariam a transição
    let poster;
    addEventListener('click', e => { poster = e.target.closest?.('.poster-container, .feed-filme, .review-poster')?.querySelector('img'); }, true);
    addEventListener('pageswap', async e => {
        const destino = e.activation?.entry?.url;
        if (!e.viewTransition || !poster || !destino || document.querySelector('.esqueleto') || !/\/filme(\.php|\/)/.test(new URL(destino).pathname)) return;
        const img = poster;
        img.style.viewTransitionName = 'poster';
        await e.viewTransition.finished.catch(() => {});
        img.style.viewTransitionName = '';
    });

    // ---------- pré-carregar o próximo clique ----------
    // com o mouse parado no link (ou o dedo encostado) o navegador já busca a página. Só páginas de leitura: ficam fora
    // sair, mensagens, busca, pessoa e perfil (gastam consulta externa) e formulários. É só o HTML: nenhum script roda antes do clique
    if (HTMLScriptElement.supports?.('speculationrules')) {
        const PAGINAS = ['index', 'filmes', 'filme', 'listas', 'lista', 'comunidades', 'comunidade', 'post', 'postFeed'];
        const regras = JSON.stringify({ prefetch: [{ where: { selector_matches: PAGINAS.map(p => `a[href^="${p}.php"]`).join(', ') }, eagerness: 'moderate' }] });
        let script;
        const ligar = () => {
            script?.remove();
            script = Object.assign(document.createElement('script'), { type: 'speculationrules', textContent: regras });
            document.head.append(script);
        };
        ligar();
        // depois de uma ação, o que foi pré-carregado pode estar velho: joga fora
        const buscar = window.fetch;
        window.fetch = async (...args) => {
            const r = await buscar(...args);
            if ((args[1]?.method || 'GET').toUpperCase() !== 'GET') ligar();
            return r;
        };
    }

    // ---------- pequenos retornos ----------
    // o menu fecha com a mesma animação com que abre. O Bootstrap o esconde na hora, então o fechamento espera a saída
    const saindo = new WeakSet();
    document.addEventListener('hide.bs.dropdown', e => {
        const menu = e.target.parentElement?.querySelector('.dropdown-menu.show');
        if (!menu || parado.matches || saindo.has(menu)) return;
        e.preventDefault();
        saindo.add(menu);
        menu.animate([{ opacity: 1 }, { opacity: 0, translate: '0 -6px', scale: '.98' }], { duration: 110, easing: 'ease-in', fill: 'forwards' }).onfinish = a => {
            bootstrap.Dropdown.getOrCreateInstance(e.target).hide();
            saindo.delete(menu);
            a.target.cancel();
        };
    });

    // ícone de favoritar, watchlist, salvar e voto dá um pulso ao toque
    document.addEventListener('click', e => {
        const icone = !parado.matches && e.target.closest('.acao-filme, .voto:not(:disabled), [data-favoritar]')?.querySelector('i');
        if (icone) requestAnimationFrame(() => icone.animate([{ scale: 1 }, { scale: 1.35, offset: .4 }, { scale: 1 }], { duration: 320, easing: 'cubic-bezier(.3, 1.4, .5, 1)' }));
    });

    // imagem de capa ainda baixando: brilho no lugar e entrada suave quando chega
    const CAPAS = '.poster-container img, .lista-poster, .comu-avatar, .filme-poster img, .elenco img, .review-poster img';
    const chegando = new IntersectionObserver(es => es.forEach(({ target: img, isIntersecting }) => { // só na tela: brilho fora dela gasta processamento à toa
        if (!isIntersecting) return;
        chegando.unobserve(img);
        if (img.complete) return;
        const caixa = img.closest('.comu-body') ? null : img.parentElement; // no card de comunidade o pai é o card inteiro
        const marcar = sim => { img.classList.toggle('baixando', sim); caixa?.classList.toggle('esperando', !!caixa.querySelector(':scope > .baixando')); }; // a pilha de capas brilha até a última chegar
        marcar(true);
        ['load', 'error'].forEach(t => img.addEventListener(t, () => marcar(false), { once: true }));
    }));
    const esperarImagens = raiz => raiz.querySelectorAll?.(CAPAS).forEach(img => {
        if (img.tagName === 'IMG' && !img.complete) chegando.observe(img);
    });
    esperarImagens(document);
    new MutationObserver(ms => ms.forEach(m => m.addedNodes.forEach(esperarImagens))).observe(document.body, { childList: true, subtree: true });

    // ---------- toque ----------
    // o card cede sob o dedo (no lugar do hover). Classe em vez de :active, que no toque atrasa ou nem chega
    let tocado, encosta;
    const soltarCard = () => { clearTimeout(encosta); tocado?.classList.remove('tocado'); tocado = null; };
    document.addEventListener('pointerdown', e => {
        soltarCard();
        const alvo = e.pointerType === 'touch' && e.target.closest('a, button, .poster-container, .lista-card, .comu-card, .review-card, .pessoa-card, .usuario-card, .chat-item, .acao-filme');
        const card = alvo && alvo.closest('.poster-container, .lista-card, .comu-card, .review-card, .pessoa-card, .usuario-card, .chat-item, .acao-filme');
        if (!card || (alvo !== card && alvo.matches('button'))) return; // botão dentro do card responde sozinho
        encosta = setTimeout(() => { tocado = card; card.classList.add('tocado'); }, 50); // rolar a página não aperta o card
    });
    ['pointerup', 'pointercancel', 'pagehide'].forEach(t => addEventListener(t, soltarCard));

    // o que está abaixo da dobra entra quando a rolagem chega nele, uma vez só
    const vistos = new WeakSet();
    const entrada = new IntersectionObserver(es => {
        const chegando = es.filter(e => { // o primeiro aviso de cada item só diz onde ele está
            const novo = !vistos.has(e.target);
            vistos.add(e.target);
            if (e.isIntersecting) entrada.unobserve(e.target);
            return e.isIntersecting && !novo && e.boundingClientRect.top > 0;
        });
        surgir(chegando.map(e => e.target));
    }, { rootMargin: '0px 0px 60px' }); // um pouco antes de aparecer, para não piscar
    document.querySelectorAll(':is(.poster-grid, .listas-grid, .comu-grid, .feed-lista, .usuarios-grid, .pessoas-grid, .review-list, .post-feed, .membros, .notif-pagina) > *').forEach(el => entrada.observe(el));

    // no celular o modal é uma folha: arrastar pela parte de cima fecha
    let arrasto;
    const comFolha = new WeakSet();
    document.addEventListener('show.bs.modal', ({ target: modal }) => { // ouvintes só no modal: no documento, atrasariam toda rolagem
        if (comFolha.has(modal)) return;
        comFolha.add(modal);
        modal.addEventListener('touchstart', comecar, { passive: true });
        modal.addEventListener('touchmove', arrastar, { passive: false });
        modal.addEventListener('touchend', largar);
        modal.addEventListener('touchcancel', largar);
    });
    const comecar = e => {
        const folha = innerWidth < 576 && e.touches.length === 1 && e.target.closest('.modal.show .modal-content');
        const y = e.touches[0].clientY;
        let rolado = false;
        for (let el = e.target; folha && el !== folha.parentElement; el = el.parentElement) rolado ||= el.scrollTop > 0; // já rolou por dentro: puxar é voltar ao começo
        if (!folha || rolado || e.target.closest('button, a, input, textarea, select') || y - folha.getBoundingClientRect().top > 72) return;
        arrasto = { dialogo: folha.closest('.modal-dialog'), y, dy: 0, hora: e.timeStamp };
    };
    const arrastar = e => {
        if (!arrasto) return;
        const dy = e.touches[0].clientY - arrasto.y;
        if (dy <= 0 && !arrasto.dy) { if (dy < 0) arrasto = null; return; } // para cima: é rolagem
        e.preventDefault(); // a folha acompanha o dedo; a página não rola junto
        arrasto.dy = Math.max(0, dy);
        Object.assign(arrasto.dialogo.style, { transition: 'none', transform: `translateY(${arrasto.dy}px)` });
    };
    const largar = e => {
        if (!arrasto) return;
        const { dialogo, dy, hora } = arrasto;
        arrasto = null;
        const fecha = e.type === 'touchend' && (dy > 110 || (dy > 30 && dy / (e.timeStamp - hora) > .5));
        dialogo.style.transition = '';
        dialogo.offsetHeight; // aplica a transição antes de soltar: a folha segue de onde o dedo parou
        dialogo.style.transform = '';
        if (fecha) bootstrap.Modal.getInstance(dialogo.closest('.modal'))?.hide();
    };

    // a entrada em sequência das grades vale só para a abertura: reordenar ou trocar um trecho não a repete
    setTimeout(() => document.documentElement.classList.add('pronto'), 900);
})();
