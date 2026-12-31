// Página de um post do feed: comentar (apagar fica no menu.js)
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
            lista.classList.add('aberta'); // o novo vai para o fim: não pode ficar recolhido
            lista.insertAdjacentHTML('beforeend', r.html);
            surgir([lista.lastElementChild]);
            lista.lastElementChild.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            form.reset();
            atualizarTotal(1);
        } catch (err) { erro.textContent = err.message || 'Não foi possível comentar agora.'; }
        botao.disabled = false;
    });

    lista.addEventListener('removido', () => atualizarTotal(-1)); // excluído pelo menu ⋯
})();
