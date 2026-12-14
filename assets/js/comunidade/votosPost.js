// up/downvote das publicações: atualiza na hora e desfaz se o servidor recusar
document.addEventListener('click', e => {
    const botao = e.target.closest('.votos[data-post] .voto');
    if (!botao) return;

    const caixa = botao.closest('.votos');
    const [up, down] = caixa.querySelectorAll('.voto');
    const voto = Number(botao.dataset.voto);
    const anterior = { meu: Number(caixa.dataset.meu), up: Number(up.querySelector('span').textContent), down: Number(down.querySelector('span').textContent) };

    const pintar = ({ meu, up: u, down: d }) => {
        caixa.dataset.meu = meu;
        up.querySelector('span').textContent = u;
        down.querySelector('span').textContent = d;
        up.classList.toggle('ativo', meu === 1); up.setAttribute('aria-pressed', meu === 1);
        down.classList.toggle('ativo', meu === -1); down.setAttribute('aria-pressed', meu === -1);
    };

    const novo = { ...anterior };
    if (novo.meu === 1) novo.up--;
    if (novo.meu === -1) novo.down--;
    novo.meu = novo.meu === voto ? 0 : voto;
    if (novo.meu === 1) novo.up++;
    if (novo.meu === -1) novo.down++;
    pintar(novo);

    const formData = new FormData();
    formData.append('idPost', caixa.dataset.post);
    fetch(`ws/comunidade/${voto === 1 ? 'wsUpVotePost' : 'wsDownVotePost'}.php`, { method: 'POST', body: formData })
        .then(resposta => resposta.json())
        .then(data => { if (!data.sucess) throw new Error(); })
        .catch(() => pintar(anterior));
});
