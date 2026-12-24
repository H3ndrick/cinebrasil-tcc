// Busca sem recarregar: o resultado e os contadores das abas acompanham a digitação. O HTML é o da própria busca.php
// (que funciona sozinha, sem este arquivo); os filmes vêm de filmes_search.php. O endereço acompanha, então voltar funciona.
(() => {
    const titulo = document.querySelector('.page-title');
    const abas = [...document.querySelectorAll('.busca-abas a')];
    const resultado = document.getElementById('buscaResultado');
    const aviso = document.getElementById('buscaAviso'); // lido pelo leitor de tela
    const forms = [...document.querySelectorAll('form[action="busca.php"]')]; // o do topo e o da página
    const CARTAO = '.poster-container, .usuario-card, .lista-card, .comu-card, .pessoa-card';

    const daUrl = () => { const p = new URLSearchParams(location.search); return { q: (p.get('q') ?? '').trim(), tipo: abas.find(a => tipoDe(a) === p.get('tipo')) ? p.get('tipo') : 'filmes' }; };
    const tipoDe = aba => new URL(aba.href).searchParams.get('tipo');
    const pagina = ({ q, tipo }) => `busca.php?${new URLSearchParams({ tipo, q })}`;

    let atual = daUrl();
    let naTela = atual.tipo;                // aba a que pertence o resultado mostrado
    let entradaNova = atual.q !== '';       // a próxima letra digitada abre uma entrada no histórico; as seguintes a reaproveitam
    let vez = 0, pedido, espera, demora;
    const filmesDe = new Map();             // apagar uma letra não consulta o TMDb de novo

    // cartão que já estava na tela continua o mesmo elemento: não pisca, não baixa a imagem nem refaz o vidro
    let vivos = new Map();
    const colocar = novo => {
        const agora = new Map();
        novo.querySelectorAll(CARTAO).forEach(el => {
            const html = el.outerHTML, igual = vivos.get(html);
            if (igual) el.replaceWith(igual);
            agora.set(html, igual ?? el);
        });
        vivos = agora;
        resultado.replaceChildren(...novo.childNodes);
    };
    const comHtml = html => { const div = document.createElement('div'); div.innerHTML = html; return div; };

    const htmlFilmes = filmes => filmes.length ? `<div class="poster-grid poster-mosaico">${filmes.map(f => `
        <button type="button" class="poster-container" data-tmdb="${Number(f.id)}" aria-label="${esc(f.title)}">
            <img src="${esc(f.poster_url || 'https://image.tmdb.org/t/p/w500' + f.poster_path)}" alt="" loading="lazy">
            <span class="overlay"><strong>${esc(f.title)}</strong><small>${esc((f.release_date || '').slice(0, 4))}</small></span>
        </button>`).join('')}</div>` : '<p class="empty-note">Nenhum filme brasileiro encontrado.</p>';
    const htmlErro = () => `<div class="empty-note"><p>Não foi possível buscar agora.</p><a class="btn btn-pilula btn-neutro" href="${esc(pagina(atual))}" data-tentar>Tentar de novo</a></div>`;

    async function buscarFilmes(q, signal) {
        if (filmesDe.has(q)) return filmesDe.get(q);
        const r = await fetch(`filmes_search.php?query=${encodeURIComponent(q)}`, { signal });
        if (!r.ok) throw new Error();
        const filmes = ((await r.json()).results || []).filter(f => f.poster_path || f.poster_url);
        filmesDe.set(q, filmes);
        return filmes;
    }
    async function buscarPagina(signal) {
        const r = await fetch(pagina(atual), { signal });
        if (!r.ok) throw new Error();
        return new DOMParser().parseFromString(await r.text(), 'text/html');
    }

    const marcarAba = () => abas.forEach(a => {
        const ativa = tipoDe(a) === atual.tipo;
        a.classList.toggle('ativa', ativa);
        ativa ? a.setAttribute('aria-current', 'page') : a.removeAttribute('aria-current');
    });
    const atualizarAbas = doc => {
        doc.querySelectorAll('.busca-abas a').forEach((nova, i) => { abas[i].setAttribute('href', nova.getAttribute('href')); abas[i].replaceChildren(...nova.childNodes); });
    };
    // os dois campos, a aba enviada com eles e a volta do login (visitante.js) seguem a busca; o campo em uso não é tocado
    const sincronizar = () => {
        forms.forEach(f => {
            if (f.elements.q !== document.activeElement) f.elements.q.value = atual.q;
            f.elements.tipo.value = atual.tipo;
        });
        document.querySelector('meta[name=pagina-php]').content = pagina(atual);
    };

    async function mostrar(nova, soFilmes = false) {
        const minha = ++vez;
        clearTimeout(espera);
        clearTimeout(demora);
        pedido?.abort();
        pedido = new AbortController();
        const { signal } = pedido;
        atual = nova;
        sincronizar();
        marcarAba();
        resultado.setAttribute('aria-busy', 'true'); // esmaece o que está na tela (style.css)
        const { q, tipo } = atual;
        titulo.textContent = q ? `Resultados para “${q}”` : 'Buscar';
        // contorno só quando demora e o que está na tela não serve: outra aba, aviso ou nada
        if (q && (naTela !== tipo || !vivos.size)) demora = setTimeout(() => { vivos.clear(); resultado.innerHTML = esqueletoTrecho(tipo); resultado.removeAttribute('aria-busy'); }, 200);
        try {
            const chegando = soFilmes ? null : buscarPagina(signal).then(doc => { if (minha === vez) atualizarAbas(doc); return doc; });
            const [doc, filmes] = await Promise.all([chegando, tipo === 'filmes' && q ? buscarFilmes(q, signal) : null]);
            if (minha !== vez) return;
            clearTimeout(demora);
            colocar(filmes ? comHtml(htmlFilmes(filmes)) : doc.getElementById('buscaResultado'));
        } catch {
            if (minha !== vez) return; // cancelada por uma busca mais nova
            clearTimeout(demora);
            colocar(comHtml(htmlErro()));
        }
        naTela = tipo;
        resultado.removeAttribute('aria-busy');
        aviso.textContent = !q ? '' : vivos.size ? `${vivos.size} ${vivos.size === 1 ? 'resultado' : 'resultados'} para “${q}”` : resultado.querySelector('p')?.textContent ?? '';
    }
    const irPara = (nova, empilhar) => {
        const url = new URL(location.href);
        url.hash = '';
        url.search = new URLSearchParams({ tipo: nova.tipo, q: nova.q });
        // tocar na aba em que já se está não cria entrada: "Voltar" pareceria não fazer nada
        history[empilhar && (nova.q !== atual.q || nova.tipo !== atual.tipo) ? 'pushState' : 'replaceState'](null, '', url);
        mostrar(nova);
    };

    forms.forEach(f => {
        const digitada = () => ({ q: f.elements.q.value.trim(), tipo: atual.tipo });
        f.addEventListener('input', () => {
            clearTimeout(espera);
            espera = setTimeout(() => {
                if (digitada().q === atual.q) return;
                irPara(digitada(), entradaNova);
                entradaNova = false;
            }, atual.tipo === 'pessoas' ? 500 : 250); // a aba de pessoas custa várias consultas ao TMDb
        });
        f.addEventListener('submit', e => {
            e.preventDefault();
            if (matchMedia('(hover: none)').matches) document.activeElement?.blur(); // celular: fecha o teclado
            if (digitada().q !== atual.q || !vivos.size) irPara(digitada(), entradaNova);
            entradaNova = true;
        });
    });
    document.querySelector('.busca-abas').addEventListener('click', e => {
        const a = e.target.closest('a');
        if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
        e.preventDefault();
        // o que acabou de ser digitado vale, mesmo antes da espera
        const campo = forms.map(f => f.elements.q).find(c => c.offsetParent) ?? forms[0].elements.q;
        irPara({ q: campo.value.trim(), tipo: tipoDe(a) }, true);
        entradaNova = true;
    });
    resultado.addEventListener('click', e => {
        const filme = e.target.closest('[data-tmdb]');
        if (filme) return cadastrarFilme(filme.dataset.tmdb);
        if (!e.target.closest('[data-tentar]')) return;
        e.preventDefault();
        mostrar(atual);
    });
    addEventListener('popstate', () => {
        const nova = daUrl();
        forms.forEach(f => { f.elements.q.value = nova.q; });
        entradaNova = nova.q !== ''; // digitar agora não apaga a busca para a qual se voltou
        mostrar(nova);
    });

    // abertura: o servidor já mandou tudo, menos os filmes
    if (atual.tipo === 'filmes' && atual.q) mostrar(atual, true);
    else resultado.querySelectorAll(CARTAO).forEach(el => vivos.set(el.outerHTML, el));
})();
