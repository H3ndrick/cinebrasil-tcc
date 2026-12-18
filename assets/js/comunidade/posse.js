// donos: adicionar outro dono ou renunciar (só quando há mais de um). A lista muda de ordem, então recarrega.
function acaoPosse(endpoint, dados) {
    const formData = new FormData();
    Object.entries(dados).forEach(([k, v]) => formData.append(k, v));
    fetch(`ws/comunidade/${endpoint}`, { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => data.sucess ? location.reload() : falhou(data.mensagem))
        .catch(() => {});
}

async function tornarDono(idComunidade, idUsuario) {
    const nome = document.querySelector(`#tr-usuario-${idUsuario} .membro-nome`)?.textContent ?? 'este membro';
    if (await confirmar({ titulo: `Tornar ${nome} dono?`, texto: 'Donos têm todos os poderes e não podem ser removidos por ninguém: só saem renunciando.', botao: 'Tornar dono', icone: 'bi-key', tipo: 'sucesso' })) {
        acaoPosse('wsPassarPosseComunidade.php', { idComunidade, idUsuario });
    }
}

async function renunciarPosse(idComunidade) {
    if (await confirmar({ titulo: 'Renunciar à posse?', texto: 'Você continua na comunidade, como usuário. Para voltar a ser dono, outro dono precisa te promover.', botao: 'Renunciar', icone: 'bi-box-arrow-right', tipo: 'aviso' })) {
        acaoPosse('wsRenunciarPosse.php', { idComunidade });
    }
}
