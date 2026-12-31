// X sobre o pôster (só para o dono): confirma no card do site e tira o filme da lista sem recarregar
document.addEventListener('click', async (e) => {
    const botao = e.target.closest('.remover-filme');
    if (!botao) return;
    const ok = await confirmar({
        titulo: `Remover "${botao.dataset.titulo}" da lista?`,
        botao: 'Remover',
        icone: 'bi-x-lg',
        tipo: 'perigo',
    });
    if (!ok) return;

    botao.disabled = true;
    try {
        const dados = new FormData();
        dados.append('idLista', document.getElementById('idLista').value);
        dados.append('idFilme', botao.dataset.idFilme);
        const resposta = await (await fetch('ws/lista/wsRemoverFilme.php', { method: 'POST', body: dados })).json();
        if (!resposta.sucess) throw new Error(resposta.mensagem);

        const grid = botao.closest('.poster-grid');
        // volta a poder ser escolhido no seletor
        const noSeletor = document.querySelector(`.seletor-filme[data-id="${botao.dataset.idFilme}"]`);
        if (noSeletor) { noSeletor.disabled = false; noSeletor.title = ''; noSeletor.setAttribute('aria-pressed', 'false'); }
        await removerSuave(botao.closest('.filme-removivel'));
        const qnt = grid.children.length;
        if (!qnt) return atualizarPartes('.lista-hero-meta', '#listaFilmes', '.lista-backdrop'); // lista vazia: a página mostra o aviso e o botão de adicionar
        document.getElementById('qntFilmesLista').textContent = `${qnt} ${qnt === 1 ? 'filme' : 'filmes'}`;
    } catch {
        botao.disabled = false;
        falhou('Não foi possível remover o filme agora.');
    }
});
