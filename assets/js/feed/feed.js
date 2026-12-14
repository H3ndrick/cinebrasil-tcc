// Feed: publicar (menções com @ e uma mídia), votar, excluir, carregar mais e "Que tal hoje?" na lateral.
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
                document.getElementById('feedVazio')?.remove();
                novo.reset(); contar();
                previa.hidden = true; previa.innerHTML = '';
            } catch (err) { erro.textContent = err.message; }
            botao.disabled = false;
        });
    }

    // ---------- votar / excluir ----------
    lista?.addEventListener('click', async e => {
        const voto = e.target.closest('.votos[data-feed] .voto');
        if (voto) {
            const caixa = voto.closest('.votos');
            try {
                const r = await post(form({ acao: 'votar', id: caixa.dataset.feed, voto: voto.dataset.voto }));
                caixa.outerHTML = r.html;
            } catch (err) { alert(err.message); }
            return;
        }
        const excluir = e.target.closest('[data-excluir-feed]');
        if (excluir) {
            if (!await confirmar({ titulo: 'Excluir este post?', texto: 'Não dá para desfazer.', botao: 'Excluir', icone: 'bi-trash3', tipo: 'perigo' })) return;
            try {
                await post(form({ acao: 'excluir', id: excluir.dataset.excluirFeed }));
                const card = excluir.closest('.feed-item');
                card.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 180 }).onfinish = () => card.remove();
                if (document.getElementById('feedComentar')) location.assign('index.php'); // estava na página do post
            } catch (err) { alert(err.message); }
        }
    });

    // ---------- carregar mais ----------
    const mais = document.getElementById('feedMais');
    mais?.addEventListener('click', async () => {
        mais.disabled = true;
        const antes = [...lista.querySelectorAll('.feed-item')].pop()?.dataset.data || '';
        const r = await (await fetch(`${WS}?acao=mais&antes=${encodeURIComponent(antes)}`)).json();
        lista.insertAdjacentHTML('beforeend', r.html || '');
        mais.disabled = false;
        if (r.fim) mais.remove();
    });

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
