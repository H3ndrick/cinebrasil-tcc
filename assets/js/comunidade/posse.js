// donos: adicionar outro dono ou renunciar (só quando há mais de um)
function acaoPosse(endpoint, dados) {
    const formData = new FormData();
    Object.entries(dados).forEach(([k, v]) => formData.append(k, v));
    fetch(`ws/comunidade/${endpoint}`, { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (!data.sucess) return falhou(data.mensagem);
            // renunciar tira os botões de dono da página inteira; promover só muda a lista de membros
            endpoint === 'wsRenunciarPosse.php' ? recarregar() : atualizarPartes('#tbody-usuarios-comunidade');
        })
        .catch(e => falhou(e.message));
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
