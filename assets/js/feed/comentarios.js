// Página de um post do feed: comentar e apagar comentário
(() => {
    const form = document.getElementById('feedComentar');
    const lista = document.getElementById('listaComentarios');
    const titulo = document.querySelector('#comentarios h2');
    const atualizarTotal = (delta) => {
        const n = parseInt(titulo.textContent, 10) + delta;
        titulo.textContent = `${n} ${n === 1 ? 'comentário' : 'comentários'}`;
    };

    form.addEventListener('submit', async e => {
        e.preventDefault();
        const erro = document.getElementById('comentarErro');
        const botao = form.querySelector('button[type="submit"]');
        if (!form.texto.value.trim()) return erro.textContent = 'Escreva um comentário.';
        botao.disabled = true;
        erro.textContent = '';
        const dados = new FormData(form);
        dados.append('acao', 'comentar');
        dados.append('id', form.dataset.post);
        try {
            const r = await (await fetch('ws/feed/wsFeed.php', { method: 'POST', body: dados })).json();
            if (!r.sucess) throw new Error(r.mensagem);
            lista.insertAdjacentHTML('beforeend', r.html);
            lista.lastElementChild.scrollIntoView({ block: 'nearest' });
            form.reset();
            atualizarTotal(1);
        } catch (err) { erro.textContent = err.message || 'Não foi possível comentar agora.'; }
        botao.disabled = false;
    });

    lista.addEventListener('click', async e => {
        const b = e.target.closest('[data-excluir-comentario]');
        if (!b) return;
        if (!await confirmar({ titulo: 'Excluir este comentário?', texto: 'Não dá para desfazer.', botao: 'Excluir', icone: 'bi-trash3', tipo: 'perigo' })) return;
        const dados = new FormData();
        dados.append('acao', 'excluirComentario');
        dados.append('id', b.dataset.excluirComentario);
        const r = await (await fetch('ws/feed/wsFeed.php', { method: 'POST', body: dados })).json();
        if (!r.sucess) return alert(r.mensagem);
        b.closest('.feed-comentario').remove();
        atualizarTotal(-1);
    });

    // vindo de uma notificação: destaca o comentário citado
    const alvo = location.hash && document.querySelector(location.hash);
    if (alvo?.classList.contains('feed-comentario')) alvo.classList.add('destacado');
})();
