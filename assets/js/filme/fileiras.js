// Fileiras estilo Netflix: cada uma carrega quando aparece na tela e busca a próxima página
// conforme rola para o lado; ao acabar as páginas, recomeça da primeira (carrossel infinito).
document.querySelectorAll('.fileira').forEach(fileira => {
    const trilho = fileira.querySelector('.carrossel-trilho');
    const fonte = fileira.dataset.fonte;
    let pagina = 0, total = 1, carregando = false;

    async function carregar() {
        if (carregando) return;
        carregando = true;
        pagina = pagina >= total ? 1 : pagina + 1;
        try {
            const dados = await (await fetch(`filmes_pagination.php?page=${pagina}${fonte ? '&' + fonte : ''}`)).json();
            total = Math.min(dados.total_pages || 1, 500); // o TMDb não serve além da página 500
            if (dados.sem_gosto) {
                trilho.innerHTML = '<a class="fileira-vazia" href="editarPerfil.php#gostos"><i class="bi bi-stars"></i> Escolha seus gêneros favoritos ou avalie filmes para receber recomendações</a>';
                fileira.classList.add('sem-setas');
                return;
            }
            const filmes = (dados.results || []).filter(f => f.poster_path || f.poster_url);
            if (!filmes.length && pagina === 1) return fileira.remove();
            trilho.insertAdjacentHTML('beforeend', filmes.map(f => `
                <button type="button" class="poster-container" data-tmdb="${f.id}" aria-label="${esc(f.title)}">
                    <img src="${esc(f.poster_url || 'https://image.tmdb.org/t/p/w342' + f.poster_path)}" alt="" loading="lazy">
                    <span class="overlay"><strong>${esc(f.title)}</strong><small>${esc((f.release_date || '').slice(0, 4))}</small></span>
                </button>`).join(''));
        } catch {
            if (pagina === 1) trilho.innerHTML = '<p class="empty-note">Não foi possível carregar agora.</p>';
        } finally {
            carregando = false;
        }
    }

    trilho.addEventListener('click', e => {
        const card = e.target.closest('[data-tmdb]');
        if (card) cadastrarFilme(card.dataset.tmdb);
    });
    // perto do fim (menos de 2 telas restantes), busca mais
    trilho.addEventListener('scroll', () => {
        if (trilho.scrollLeft + trilho.clientWidth * 3 > trilho.scrollWidth) carregar();
    }, { passive: true });
    fileira.querySelector('.anterior').addEventListener('click', () => deslizar(trilho, -1));
    fileira.querySelector('.proxima').addEventListener('click', () => deslizar(trilho, 1));

    new IntersectionObserver((entradas, obs) => {
        if (entradas[0].isIntersecting) { obs.disconnect(); carregar(); }
    }, { rootMargin: '400px 0px' }).observe(fileira);
});

// Avança uma "tela" de pôsteres inteiros, animando quadro a quadro: o scroll suave nativo
// é ignorado pelo Chrome quando as animações do sistema estão desligadas.
function deslizar(trilho, direcao) {
    const card = trilho.querySelector('.poster-container');
    if (!card) return;
    const passo = card.offsetWidth + parseFloat(getComputedStyle(trilho).columnGap);
    const porTela = Math.max(1, Math.floor((trilho.clientWidth + 1) / passo));
    const de = trilho.scrollLeft;
    const max = trilho.scrollWidth - trilho.clientWidth;
    const para = Math.max(0, Math.min(max, (Math.round(de / passo) + direcao * porTela) * passo));
    const t0 = performance.now(), duracao = 450;
    cancelAnimationFrame(trilho._animacao);
    trilho.style.scrollSnapType = 'none'; // o encaixe puxaria de volta a cada quadro
    const quadro = (t) => {
        const k = Math.min((t - t0) / duracao, 1);
        const suave = k < .5 ? 4 * k ** 3 : 1 - (-2 * k + 2) ** 3 / 2; // acelera e freia
        trilho.scrollLeft = de + (para - de) * suave;
        if (k < 1) trilho._animacao = requestAnimationFrame(quadro);
        else trilho.style.scrollSnapType = '';
    };
    trilho._animacao = requestAnimationFrame(quadro);
}

// link de gênero vindo da página do filme (#genero-18): rola até a fileira
document.getElementById(location.hash.slice(1))?.scrollIntoView();
