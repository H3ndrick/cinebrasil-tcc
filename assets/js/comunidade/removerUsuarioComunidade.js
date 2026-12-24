async function removerUsuarioComunidade(idComunidade, idUsuario){
    const nome = document.querySelector(`#tr-usuario-${idUsuario} .membro-nome`)?.textContent ?? 'este membro';
    if (!await confirmar({ titulo: `Remover ${nome} da comunidade?`, texto: 'A pessoa deixa de ser membro.', botao: 'Remover', icone: 'bi-person-x', tipo: 'perigo' })) return;

    let formData = new FormData();
    formData.append('idComunidade', idComunidade);
    formData.append('idUsuario', idUsuario);

    fetch(`${baseUrl}comunidade/wsRemoverUsuarioComunidade.php`, {
        'method' : 'POST',
        'body' : formData
    }).then(response => {
        if(!response.ok){
            throw new Error('Não foi possível remover o usuário da comunidade.');
        }

        return response.json();
    })
    .then(data => {

        if(!data.sucess) falhou(data.mensagem);
        else {
            removerSuave(document.getElementById(`tr-usuario-${idUsuario}`));
        }
    }).catch(() => falhou('Não foi possível remover agora.'));
}