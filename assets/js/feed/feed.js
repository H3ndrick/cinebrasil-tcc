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
                await animar(() => lista.insertAdjacentHTML('afterbegin', r.html), lista.children); // os outros descem para dar lugar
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
            const desfazer = votarNaHora(voto);
            try { await post(form({ acao: 'votar', id: voto.closest('.votos').dataset.feed, voto: voto.dataset.voto })); }
            catch (err) { desfazer(); falhou(err.message); }
        }
    });

    // ---------- carregar mais ----------
    // só carrega mais quando o botão é apertado, para o footer continuar alcançável (no celular a lista também começa curta)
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
            let tirar = () => {};
            const vistos = new Set(lista.querySelectorAll('.feed-item:not(.hidden)'));
            try {
                if (!lista.querySelector('.feed-item.hidden')) { // não há escondidos: busca no servidor
                    const antes = [...lista.querySelectorAll('.feed-item')].pop()?.dataset.data || '';
                    tirar = esqueletoEspera(lista, 'postFeed', 3, 'feed-lista');
                    const r = await (await fetch(`${WS}?acao=mais&antes=${encodeURIComponent(antes)}`)).json();
                    tirar();
                    if (!r.sucess) throw new Error(r.mensagem); // sessão expirada: não insere nada
                    lista.insertAdjacentHTML('beforeend', r.html || '');
                    acabou = r.fim;
                }
                visiveis += PASSO_CELULAR;
                mostrar();
                surgir([...lista.querySelectorAll('.feed-item:not(.hidden)')].filter(i => !vistos.has(i)));
            } finally { tirar(); carregando = mais.disabled = false; }
        };
        mostrar();
        mais.addEventListener('click', () => carregar().catch(err => falhou(err.message)));
    }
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
