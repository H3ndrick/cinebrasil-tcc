// Cards clicáveis, "Mostrar mais" em textos longos e listas longas. Usado no site inteiro.
(() => {
    // clicar numa área livre de um card ([data-href]) abre o item; o que tem ação própria continua com ela
    const PROPRIO = 'a, button, input, textarea, select, label, video, audio, [role="button"], [data-bs-toggle], .votos, .dropdown-menu';
    let menuAberto = false; // o Bootstrap fecha o menu antes do clique chegar aqui
    document.addEventListener('pointerdown', () => { menuAberto = !!document.querySelector('.menu-mais .show'); }, true);
    document.addEventListener('click', e => {
        const card = e.target.closest('[data-href]');
        if (!card || menuAberto || e.defaultPrevented || e.target.closest(PROPRIO) || String(getSelection())) return;
        const destino = new URL(card.dataset.href, document.baseURI);
        if (destino.pathname === location.pathname && destino.search === location.search) return; // já estou no item
        if (e.ctrlKey || e.metaKey || e.shiftKey) open(destino, '_blank');
        else { window.navegando?.(destino); location.assign(destino); }
    });

    // link para uma parte da própria página (#comentarios) não entra no histórico, senão o "Voltar" fica nela
    document.addEventListener('click', e => {
        const a = e.target.closest('a[href^="#"]'); // com o <base>, '#x' sem tratamento levaria à raiz do site
        if (!a || e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || a.hash.length < 2) return;
        e.preventDefault();
        history.replaceState(history.state, '', location.pathname + location.search + a.hash);
        document.getElementById(decodeURIComponent(a.hash.slice(1)))?.scrollIntoView();
        window.revelarAlvo?.();
    });

    // up/downvote na hora, antes da resposta; devolve como desfazer se o servidor recusar
    window.votarNaHora = botao => {
        const caixa = botao.closest('.votos');
        const [up, down] = caixa.querySelectorAll('.voto');
        const voto = Number(botao.dataset.voto);
        const anterior = { meu: Number(caixa.dataset.meu), up: Number(up.querySelector('span').textContent), down: Number(down.querySelector('span').textContent) };
        const pintar = ({ meu, up: u, down: d }) => {
            caixa.dataset.meu = meu;
            up.querySelector('span').textContent = u;
            down.querySelector('span').textContent = d;
            up.classList.toggle('ativo', meu === 1); up.setAttribute('aria-pressed', meu === 1);
            down.classList.toggle('ativo', meu === -1); down.setAttribute('aria-pressed', meu === -1);
        };
        const novo = { ...anterior };
        if (novo.meu === 1) novo.up--;
        if (novo.meu === -1) novo.down--;
        novo.meu = novo.meu === voto ? 0 : voto;
        if (novo.meu === 1) novo.up++;
        if (novo.meu === -1) novo.down++;
        pintar(novo);
        return () => pintar(anterior);
    };

    const botao = (classe, texto) => Object.assign(document.createElement('button'), { type: 'button', className: classe, textContent: texto });

    // texto acima de 6 linhas (.recolhivel no CSS) ganha "Mostrar mais"
    const medir = new ResizeObserver(entradas => entradas.forEach(({ target: el }) => {
        if (el.classList.contains('aberto') || !el.clientHeight) return; // aberto ou escondido
        const corta = el.scrollHeight > el.clientHeight + 1;
        const tem = el.nextElementSibling?.matches('.mostrar-mais');
        el.classList.toggle('cortado', corta);
        if (corta && !tem) el.after(botao('mostrar-mais', 'Mostrar mais'));
        else if (!corta && tem) el.nextElementSibling.remove();
    }));

    // listas longas (.limitada no CSS) mostram os 10 primeiros até pedirem o resto
    function botoesDasListas() {
        document.querySelectorAll('.limitada').forEach(lista => {
            const tem = lista.nextElementSibling?.matches('.mostrar-mais-lista');
            const precisa = !lista.classList.contains('aberta') && lista.children.length > 10;
            if (precisa && !tem) lista.after(botao('btn btn-outline-light btn-sm d-block mx-auto mt-3 mostrar-mais-lista', lista.dataset.rotulo || 'Mostrar mais comentários'));
            else if (!precisa && tem) lista.nextElementSibling.remove();
        });
    }

    document.addEventListener('click', e => {
        const texto = e.target.closest('.mostrar-mais');
        if (texto) texto.textContent = texto.previousElementSibling.classList.toggle('aberto') ? 'Mostrar menos' : 'Mostrar mais';
        const lista = e.target.closest('.mostrar-mais-lista');
        if (lista) { lista.previousElementSibling.classList.add('aberta'); lista.remove(); }
    });

    // o conteúdo também chega depois (carregar mais, comentar, análises): observa o que for entrando
    const varrer = () => { document.querySelectorAll('.recolhivel').forEach(el => medir.observe(el)); botoesDasListas(); };
    varrer();
    new MutationObserver(varrer).observe(document.body, { childList: true, subtree: true });

    // link direto para um comentário ou análise além dos 10 primeiros: .destacado aparece mesmo recolhido
    window.revelarAlvo = () => {
        const alvo = location.hash.length > 1 && document.getElementById(location.hash.slice(1));
        if (!alvo || !alvo.parentElement.classList.contains('limitada')) return;
        alvo.classList.add('destacado');
        alvo.scrollIntoView({ block: 'center' });
    };
    addEventListener('DOMContentLoaded', revelarAlvo); // depois do ordenar.js
    addEventListener('hashchange', revelarAlvo);
})();
