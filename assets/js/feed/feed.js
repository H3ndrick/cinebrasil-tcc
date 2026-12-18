// Feed: publicar (menções com @ e uma mídia), votar, carregar mais e "Que tal hoje?" na lateral.
// Também roda na aba Atividade do perfil (só a lista).
(() => {
    const WS = 'ws/feed/wsFeed.php';
    const lista = document.getElementById('feedLista');
    async function post(dados) {
        const r = await (await fetch(WS, { method: 'POST', body: dados })).json();
        if (!r.sucess) throw new Error(r.mensagem || 'Algo deu errado.');
        return r;
    }
    const form = (obj) => { const f = new FormData(); Object.entries(obj).forEach(([k, v]) => f.append(k, v)); return f; };
    const celular = matchMedia('(max-width: 991.98px)').matches; // mesma quebra em que a lateral vai para baixo
    const PASSO_CELULAR = 6;
    let visiveis = celular ? PASSO_CELULAR : Infinity;

    // ---------- novo post (só no início) ----------
    const novo = document.getElementById('feedNovo');
    if (novo) {
        const texto = document.getElementById('feedTexto');
        const contador = document.getElementById('feedContador');
        const erro = document.getElementById('feedErro');
        const arquivo = document.getElementById('feedMidia');
        const previa = document.getElementById('feedPrevia');

        const contar = () => {
            const resta = 500 - texto.value.length;
            contador.textContent = resta;
            contador.classList.toggle('perto', resta < 50);
        };
        texto.addEventListener('input', contar);
        document.getElementById('feedArroba').addEventListener('click', () => texto.abrirMencao());

        // mídia: prévia com botão para tirar
        arquivo.addEventListener('change', () => {
            const f = arquivo.files[0];
            if (!f) return;
            const url = URL.createObjectURL(f);
            previa.innerHTML = (f.type.startsWith('video/') ? `<video src="${url}" muted controls></video>` : `<img src="${url}" alt="">`)
                + '<button type="button" aria-label="Tirar mídia"><i class="bi bi-x-lg"></i></button>';
            previa.hidden = false;
        });
        previa.addEventListener('click', e => {
            if (!e.target.closest('button')) return;
            arquivo.value = ''; previa.hidden = true; previa.innerHTML = '';
        });

        novo.addEventListener('submit', async e => {
            e.preventDefault();
            if (!texto.value.trim() && !arquivo.files.length) return erro.textContent = 'Escreva alguma coisa ou anexe uma mídia.';
            const botao = document.getElementById('feedPublicar');
            botao.disabled = true;
            erro.textContent = '';
            const dados = form({ acao: 'publicar', texto: texto.value, mencoes: novo.elements.mencoes.value });
            if (arquivo.files[0]) dados.append('midia', arquivo.files[0]);
            try {
                const r = await post(dados);
                lista.insertAdjacentHTML('afterbegin', r.html);
                visiveis++; // o novo não empurra outro para fora
                document.getElementById('feedVazio')?.remove();
                novo.reset(); contar();
                previa.hidden = true; previa.innerHTML = '';
                sucesso('Publicado!');
            } catch (err) { erro.textContent = err.message; }
            botao.disabled = false;
        });
    }

    // ---------- votar ----------
    lista?.addEventListener('click', async e => {
        const voto = e.target.closest('.votos[data-feed] .voto');
        if (voto) {
            const caixa = voto.closest('.votos');
            try {
                const r = await post(form({ acao: 'votar', id: caixa.dataset.feed, voto: voto.dataset.voto }));
                caixa.outerHTML = r.html;
            } catch (err) { falhou(err.message); }
        }
    });

    // ---------- carregar mais ----------
    // computador: carrega sozinho 3 vezes e depois só pelo botão, para o footer continuar alcançável.
    // celular: lista curta e só pelo botão, para chegar logo aos tópicos da lateral
    const mais = document.getElementById('feedMais');
    if (mais) {
        let acabou = mais.classList.contains('hidden'), carregando = false;
        const mostrar = () => {
            const itens = [...lista.querySelectorAll('.feed-item')];
            itens.forEach((item, i) => item.classList.toggle('hidden', i >= visiveis));
            mais.classList.toggle('hidden', acabou && itens.length <= visiveis);
        };
        const carregar = async () => {
            carregando = mais.disabled = true;
            try {
                if (!lista.querySelector('.feed-item.hidden')) { // não há escondidos: busca no servidor
                    const antes = [...lista.querySelectorAll('.feed-item')].pop()?.dataset.data || '';
                    const r = await (await fetch(`${WS}?acao=mais&antes=${encodeURIComponent(antes)}`)).json();
                    if (!r.sucess) throw new Error(r.mensagem); // sessão expirada: não insere nada
                    lista.insertAdjacentHTML('beforeend', r.html || '');
                    acabou = r.fim;
                }
                visiveis += PASSO_CELULAR;
                mostrar();
            } finally { carregando = mais.disabled = false; }
        };
        mostrar();
        mais.addEventListener('click', () => carregar().catch(err => falhou(err.message)));
        if (!celular) {
            let automaticas = 3;
            new IntersectionObserver(async ([entrada], observador) => {
                if (!entrada.isIntersecting || carregando) return;
                try { await carregar(); } catch { return observador.disconnect(); } // falhou: fica só o botão
                observador.unobserve(mais);
                if (--automaticas > 0) observador.observe(mais); // observar de novo confere se ainda está perto
            }, { rootMargin: '600px' }).observe(mais);
        }
    }

    // ---------- "Que tal hoje?": sorteia outro filme da watchlist ----------
    const sorteio = document.getElementById('feedSorteio');
    document.getElementById('feedSortear')?.addEventListener('click', () => {
        const filmes = JSON.parse(sorteio.dataset.filmes);
        const atual = sorteio.querySelector('a').getAttribute('href');
        const outros = filmes.filter(f => `filme.php?id=${f.id}` !== atual);
        const f = outros[Math.floor(Math.random() * outros.length)];
        const link = sorteio.querySelector('a');
        link.href = `filme.php?id=${f.id}`;
        link.innerHTML = `<img src="${esc(f.capa)}" alt=""><strong>${esc(f.titulo)}</strong>`;
        link.animate([{ opacity: 0, transform: 'translateY(6px)' }, { opacity: 1, transform: 'none' }], { duration: 250 });
    });
})();

// lateral: rola junto com a página até o fim dela aparecer e então fica presa embaixo,
// em vez de ficar presa no topo com o resto escondido até o feed acabar
(() => {
    const lateral = document.querySelector('.feed-lateral');
    if (!lateral) return;
    const ajustar = () => { lateral.style.top = Math.min(88, innerHeight - lateral.offsetHeight - 24) + 'px'; };
    new ResizeObserver(ajustar).observe(lateral);
    addEventListener('resize', ajustar);
})();
