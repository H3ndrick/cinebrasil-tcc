// dono da lista: envia os filmes escolhidos na aba e mostra na página sem recarregar
document.addEventListener('filmesEscolhidos', e => {
    const formData = new FormData();
    formData.append('idLista', document.getElementById('idListaSeletor').value);
    e.detail.forEach(f => formData.append('filmes[]', f.id));

    const botao = document.getElementById('seletorConfirmar');
    botao.disabled = true;
    fetch('ws/lista/wsAdicionarFilmes.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (!data.sucess) throw new Error(data.mensagem);
            // no seletor eles passam a aparecer como já escolhidos
            e.detail.forEach(f => { const i = document.querySelector(`.seletor-filme[data-id="${f.id}"]`); i.disabled = true; i.title = 'Já está na lista'; });
            bootstrap.Modal.getInstance('#modalSeletorFilmes')?.hide();
            return atualizarPartes('.lista-hero-meta', '#listaFilmes', '.lista-backdrop');
        })
        .then(() => sucesso(e.detail.length === 1 ? 'Filme adicionado!' : 'Filmes adicionados!'))
        .catch(erro => { botao.disabled = false; falhou(erro.message); });
});
