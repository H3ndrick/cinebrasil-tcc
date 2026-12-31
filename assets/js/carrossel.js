// Carrossel de rolagem lateral (fileiras de filmes e elenco). O HTML é:
// <div class="carrossel"> <button class="carrossel-seta anterior"> <ul|div class="carrossel-trilho|elenco"> <button class="carrossel-seta proxima"> </div>
// As setas só aparecem quando dá para ir naquele lado, e a borda esmaece onde há mais itens, para ficar claro que continua.
function carrossel(raiz) {
    const trilho = raiz.querySelector('.carrossel-trilho, .elenco');
    const anterior = raiz.querySelector('.anterior'), proxima = raiz.querySelector('.proxima');
    if (!trilho) return;

    function atualizar() {
        const max = trilho.scrollWidth - trilho.clientWidth;
        raiz.classList.toggle('tem-antes', trilho.scrollLeft > 1);
        raiz.classList.toggle('tem-mais', trilho.scrollLeft < max - 1);
    }
    trilho.addEventListener('scroll', atualizar, { passive: true });
    addEventListener('resize', atualizar);
    new MutationObserver(atualizar).observe(trilho, { childList: true }); // fileiras carregam cards depois
    new ResizeObserver(atualizar).observe(trilho);
    // imagens que chegam depois mudam a largura útil
    trilho.addEventListener('load', atualizar, true);
    anterior?.addEventListener('click', () => deslizar(trilho, -1));
    proxima?.addEventListener('click', () => deslizar(trilho, 1));
    atualizar();
}

// Avança uma "tela" de itens inteiros, animando quadro a quadro: o scroll suave nativo
// é ignorado pelo Chrome quando as animações do sistema estão desligadas.
function deslizar(trilho, direcao) {
    const item = trilho.firstElementChild;
    if (!item) return;
    const passo = item.offsetWidth + parseFloat(getComputedStyle(trilho).columnGap || 0);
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

document.querySelectorAll('.carrossel').forEach(carrossel);
