// abas Membros / Retidos do gerenciar comunidade (#retidos na URL abre direto a segunda)
const abas = document.querySelectorAll('.gerenciar-abas [role="tab"]');
function abrirAba(aba) {
    abas.forEach(a => {
        const ativa = a === aba;
        a.setAttribute('aria-selected', ativa);
        document.getElementById(a.getAttribute('aria-controls')).hidden = !ativa;
    });
}
abas.forEach(a => a.addEventListener('click', () => abrirAba(a)));
const abaUrl = location.hash.slice(1) || new URLSearchParams(location.search).get('aba');
if (document.getElementById('aba-' + abaUrl)) abrirAba(document.getElementById('aba-' + abaUrl));

// pedidos para entrar: aceitar põe a pessoa na comunidade; o card sai da lista
document.getElementById('blocoPedidos')?.addEventListener('click', async e => {
    const b = e.target.closest('[data-pedido-com]');
    if (!b) return;
    const card = b.closest('.pedido-card');
    card.querySelectorAll('button').forEach(x => x.disabled = true);
    const dados = new FormData();
    dados.append('idComunidade', document.getElementById('blocoPedidos').dataset.id);
    dados.append('idUsuario', card.dataset.id);
    dados.append('acao', b.dataset.pedidoCom);
    const r = await fetch('ws/comunidade/wsPedidoComunidade.php', { method: 'POST', body: dados }).then(x => x.json()).catch(() => ({}));
    if (!r.sucess) { falhou(r.mensagem); card.querySelectorAll('button').forEach(x => x.disabled = false); return; }
    if (b.dataset.pedidoCom === 'aceitar') atualizarPartes('#tbody-usuarios-comunidade', '#aba-membros'); // entra na lista de membros
    card.remove();
    const resto = document.querySelectorAll('.pedido-card').length;
    const qnt = document.getElementById('qntPedidos');
    if (qnt) resto ? qnt.textContent = resto : qnt.remove();
    document.getElementById('semPedidos').hidden = resto > 0;
});

// liberar volta o conteúdo para a comunidade; excluir apaga de vez
document.getElementById('listaRetidos').addEventListener('click', async e => {
    const botao = e.target.closest('[data-retido]');
    if (!botao) return;
    e.preventDefault();
    const excluir = botao.dataset.retido === 'excluir';
    if (excluir && !await confirmar({ titulo: 'Excluir de vez?', texto: 'O conteúdo e as respostas a ele serão apagados. Não dá para desfazer.', botao: 'Excluir', icone: 'bi-trash3', tipo: 'perigo' })) return;

    const formData = new FormData();
    const id = botao.closest('.retido').dataset.id;
    formData.append('idPost', id);
    fetch(`ws/comunidade/${excluir ? 'wsDeletePostRetido' : 'wsPermitirPostRetido'}.php`, { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (!(data.sucess || data.success)) return falhou(data.mensagem);
            document.getElementById(`retido-${id}`).remove();
            const restantes = document.querySelectorAll('#listaRetidos .retido').length;
            document.getElementById('qntRetidos').textContent = restantes;
            document.getElementById('semRetidos').hidden = restantes > 0;
        })
        .catch(() => falhou());
});
