// baseUrl vem do main.js, carregado antes nesta página

const campoComentario = document.getElementById('comentario');
const contadorComentario = document.getElementById('comentarioContador');
campoComentario.addEventListener('input', () => {
    const resta = 500 - campoComentario.value.length;
    contadorComentario.textContent = resta;
    contadorComentario.classList.toggle('perto', resta < 50);
});

document.getElementById('btnCriarPublicacao').addEventListener('click', async e => {
    e.preventDefault();
    const botao = e.currentTarget, form = document.getElementById('formComentario'), erro = document.getElementById('comentarioError');
    botao.disabled = true;
    botao.setAttribute('aria-busy', 'true');
    erro.textContent = '';
    try {
        // keepalive: sair da página logo depois de enviar não cancela
        const data = await (await fetch('ws/comunidade/wsCreateComentario.php', { method: 'POST', keepalive: true, body: new FormData(form) })).json();
        if (data.sucess === false) { erro.textContent = data.mensagem; return; }
        form.reset();
        campoComentario.dispatchEvent(new Event('input')); // zera o contador
        history.replaceState(history.state, '', location.pathname + location.search + '#containerPost-' + data.idComentario);
        if (await atualizarPartes('#comentarios .analises-topo', '#comentariosConteudo')) {
            const novo = document.getElementById('containerPost-' + data.idComentario);
            revelarAlvo(); // cards.js: aparece mesmo com a lista recolhida
            novo?.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
    } catch {
        falhou('Não foi possível comentar agora.');
    } finally {
        botao.disabled = false;
        botao.removeAttribute('aria-busy');
    }
});
