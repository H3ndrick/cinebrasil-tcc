// up/downvote das publicações: atualiza na hora e desfaz se o servidor recusar (votarNaHora, em cards.js)
document.addEventListener('click', e => {
    const botao = e.target.closest('.votos[data-post] .voto');
    if (!botao) return;
    const desfazer = votarNaHora(botao);
    const formData = new FormData();
    formData.append('idPost', botao.closest('.votos').dataset.post);
    fetch(`ws/comunidade/${botao.dataset.voto === '1' ? 'wsUpVotePost' : 'wsDownVotePost'}.php`, { method: 'POST', body: formData })
        .then(resposta => resposta.json())
        .then(data => { if (!data.sucess) throw new Error(); })
        .catch(desfazer);
});
