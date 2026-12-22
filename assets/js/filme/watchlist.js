// Adiciona ou remove o filme da watchlist sem recarregar a página
document.addEventListener('click', async e => { // delegado: os botões são trocados depois de avaliar
    const botao = e.target.closest('#btnWatchlist');
    if (!botao) return;
    botao.disabled = true;
    try {
        const dados = new FormData();
        dados.append('idFilme', botao.dataset.idFilme);
        const resposta = await (await fetch('ws/filme/wsWatchlist.php', { method: 'POST', body: dados })).json();
        if (!resposta.sucess) throw new Error(resposta.mensagem);

        const esta = resposta.naWatchlist;
        botao.classList.toggle('ativo', esta);
        botao.setAttribute('aria-pressed', esta);
        botao.querySelector('i').className = 'bi ' + (esta ? 'bi-bookmark-check-fill' : 'bi-bookmark-plus');
        botao.querySelector('span').textContent = esta ? 'Na watchlist' : 'Watchlist';
    } catch {
        falhou('Não foi possível atualizar sua watchlist agora.');
    } finally {
        botao.disabled = false;
    }
});
