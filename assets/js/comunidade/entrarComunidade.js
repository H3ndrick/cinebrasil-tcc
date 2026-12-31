// delegado: a área de ações é trocada sem recarregar (atualizarPartes, em transicao.js)
const PARTES_COMUNIDADE = ['.comu-sobre', '.filme-meta', '.analises-topo', '#post-list', '.comu-acoes'];

// entrar, sair e pedir: mesmo caminho, com retorno na tela
async function acaoComunidade(ws, botao, mensagem, campos = {}) {
    const formData = new FormData();
    formData.append('idComunidade', document.getElementById('inputIdComunidade').value);
    Object.entries(campos).forEach(([k, v]) => formData.append(k, v));
    botao.disabled = true;
    botao.setAttribute('aria-busy', 'true');
    try {
        const r = await (await fetch(`ws/comunidade/${ws}.php`, { method: 'POST', body: formData })).json();
        if (r.sucess === false) throw new Error(r.mensagem);
        await atualizarPartes(...PARTES_COMUNIDADE);
        sucesso(mensagem);
    } catch (erro) {
        falhou(erro.message);
    } finally {
        botao.disabled = false;
        botao.removeAttribute('aria-busy');
    }
}

document.addEventListener('click', e => {
    const entrar = e.target.closest('#btnEntrarComunidade');
    if (entrar) return acaoComunidade('wsEntrarComunidade', entrar, 'Você entrou na comunidade!');
    const pedido = e.target.closest('[data-pedido-comunidade]');
    if (pedido) acaoComunidade('wsPedidoComunidade', pedido, pedido.dataset.pedidoComunidade === 'pedir' ? 'Pedido enviado!' : 'Pedido cancelado', { acao: pedido.dataset.pedidoComunidade });
});
