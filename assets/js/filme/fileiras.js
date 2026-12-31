// Fileiras estilo Netflix: cada uma carrega quando aparece na tela e busca a próxima página
// conforme rola para o lado; ao acabar as páginas, recomeça da primeira (carrossel infinito).
document.querySelectorAll('.fileira').forEach(fileira => {
    const trilho = fileira.querySelector('.carrossel-trilho');
    const fonte = fileira.dataset.fonte;
    let pagina = 0, total = 1, carregando = false;
    // esqueleto até a primeira página chegar
    trilho.innerHTML = '<esq-b class="poster-container" aria-hidden="true"></esq-b>'.repeat(8);
    trilho.classList.add('esq-trecho');
    trilho.style.cssText = esqueletoFase();
    const tirarEsqueleto = () => { if (trilho.classList.contains('esq-trecho')) { trilho.classList.remove('esq-trecho'); trilho.replaceChildren(); } };

    async function carregar() {
        if (carregando) return;
        carregando = true;
        fileira.classList.add('carregando');
        pagina = pagina >= total ? 1 : pagina + 1;
        try {
            const dados = await (await fetch(`filmes_pagination.php?page=${pagina}${fonte ? '&' + fonte : ''}`)).json();
            tirarEsqueleto();
            total = Math.min(dados.total_pages || 1, 500); // o TMDb não serve além da página 500
            if (dados.sem_gosto) return fileira.remove(); // sem gênero nem avaliação positiva: não há "Para você"
            const filmes = (dados.results || []).filter(f => f.poster_path || f.poster_url);
            if (!filmes.length && pagina === 1) return fileira.remove();
            const antes = trilho.children.length;
            trilho.insertAdjacentHTML('beforeend', filmes.map(f => `
                <button type="button" class="poster-container" data-tmdb="${f.id}" aria-label="${esc(f.title)}">
                    <img src="${esc(f.poster_url || 'https://image.tmdb.org/t/p/w342' + f.poster_path)}" alt="" loading="lazy">
                    <span class="overlay"><strong>${esc(f.title)}</strong><small>${esc((f.release_date || '').slice(0, 4))}</small></span>
                </button>`).join(''));
            if (pagina === 1 && !antes) surgir(trilho.children);
        } catch {
            tirarEsqueleto();
            if (pagina === 1) trilho.innerHTML = '<p class="empty-note">Não foi possível carregar agora.</p>';
        } finally {
            carregando = false;
            fileira.classList.remove('carregando');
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

    new IntersectionObserver((entradas, obs) => {
        if (entradas[0].isIntersecting) { obs.disconnect(); carregar(); }
    }, { rootMargin: '400px 0px' }).observe(fileira);
});

// link de gênero vindo da página do filme (#genero-18): rola até a fileira
document.getElementById(location.hash.slice(1))?.scrollIntoView();
