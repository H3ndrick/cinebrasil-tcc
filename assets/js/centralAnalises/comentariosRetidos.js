// Central de comentários retidos: abas Publicações/Avaliações (scroll lateral) e liberar/excluir com confirmação
const janelaRetidos = document.getElementById('janelaRetidos');
abasDeslizantes(document.getElementById('abasRetidos'), janelaRetidos).pular(+janelaRetidos.dataset.aba || 0);

const TEXTOS_RETIDO = {
    'post-liberar': { titulo: 'Liberar esta publicação?', texto: 'Ela volta a aparecer na comunidade para todos.', botao: 'Liberar', icone: 'bi-check2', tipo: 'sucesso' },
    'post-excluir': { titulo: 'Excluir a publicação de vez?', texto: 'O conteúdo e as respostas a ele serão apagados. Não dá para desfazer.', botao: 'Excluir', icone: 'bi-trash3', tipo: 'perigo' },
    'feed-liberar': { titulo: 'Liberar este post?', texto: 'Ele volta a aparecer no feed e no perfil para todos.', botao: 'Liberar', icone: 'bi-check2', tipo: 'sucesso' },
    'feed-excluir': { titulo: 'Excluir o post de vez?', texto: 'O post e os comentários dele serão apagados. Não dá para desfazer.', botao: 'Excluir', icone: 'bi-trash3', tipo: 'perigo' },
    'avaliacao-liberar': { titulo: 'Liberar esta avaliação?', texto: 'Ela volta a aparecer na página do filme para todos.', botao: 'Liberar', icone: 'bi-check2', tipo: 'sucesso' },
    'avaliacao-excluir': { titulo: 'Excluir a avaliação de vez?', texto: 'A nota e o comentário serão apagados. Não dá para desfazer.', botao: 'Excluir', icone: 'bi-trash3', tipo: 'perigo' },
};

janelaRetidos.addEventListener('click', async (e) => {
    const botao = e.target.closest('[data-retido]');
    if (!botao) return;
    e.preventDefault();
    const card = botao.closest('.retido');
    const tipo = card.dataset.tipo, acao = botao.dataset.retido;
    if (!await confirmar(TEXTOS_RETIDO[`${tipo}-${acao}`])) return;

    const dados = new FormData();
    let url;
    if (tipo === 'feed') {
        dados.append('acao', acao === 'excluir' ? 'excluirRetido' : 'liberar');
        dados.append('id', card.dataset.id);
        url = 'ws/feed/wsFeed.php';
    } else if (tipo === 'post') {
        dados.append('idPost', card.dataset.id);
        url = acao === 'excluir' ? 'ws/comunidade/wsDeletePostRetido.php' : 'ws/comunidade/wsPermitirPostRetido.php';
    } else {
        dados.append('idFilme', card.dataset.filme);
        dados.append('idUsuario', card.dataset.usuario);
        url = acao === 'excluir' ? 'ws/filme/wsDeleteAnalise.php' : 'ws/filme/wsPermitirAvaliacaoRetida.php';
    }

    botao.closest('.retido-acoes').classList.add('ocupado');
    try {
        const r = await (await fetch(url, { method: 'POST', body: dados })).json();
        if (!(r.sucess || r.success)) throw new Error(r.mensagem);
        const secao = card.closest('section');
        const indice = [...secao.parentElement.children].indexOf(secao);
        card.animate([{ opacity: 1 }, { opacity: 0, transform: 'translateX(12px)' }], { duration: 200 }).onfinish = () => {
            card.remove();
            document.querySelector(`[data-qnt="${indice}"]`).textContent = secao.querySelectorAll('.retido').length;
        };
    } catch (erro) {
        botao.closest('.retido-acoes').classList.remove('ocupado');
        falhou(erro.message || 'Não foi possível concluir agora.');
    }
});
