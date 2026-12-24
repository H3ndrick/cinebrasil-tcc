async function removerAdmComunidade(idComunidade, idUsuario, isDono){
    const nome = document.querySelector(`#tr-usuario-${idUsuario} .membro-nome`)?.textContent ?? 'este membro';
    if (!await confirmar({ titulo: `Remover o cargo de Adm de ${nome}?`, texto: 'Continua na comunidade, sem poderes de moderação.', botao: 'Remover Adm', icone: 'bi-shield-x', tipo: 'perigo' })) return;

    let formData = new FormData();
    formData.append('idComunidade', idComunidade);
    formData.append('idUsuario', idUsuario);

    fetch(`${baseUrl}comunidade/wsRemoverAdmComunidade.php`, {
        'method' : 'POST',
        'body' : formData
    }).then(response => {
        if(!response.ok){
            throw new Error('Não foi possível remover o ADM do usuário.');
        }

        return response.json();
    })
    .then(data => {;

        if(!data.sucess) falhou(data.mensagem);
        else {
            document.getElementById(`role-usuario-${idUsuario}`).innerHTML = `
                <span class="badge rounded-pill tag-usuario">Usuário</span>
            `;

            // mesma ordem do gerenciarComunidade.php
            document.getElementById(`gerenciar-usuario-${idUsuario}`).innerHTML =
                (isDono ? `<a href="#" onclick="tornarDono(${idComunidade}, ${idUsuario})">Tornar dono</a>` : '')
                + `<a href="#" onclick="tornarAdmComunidade(${idComunidade}, ${idUsuario}, ${isDono})">Tornar Adm</a>`
                + `<a href="#" onclick="removerUsuarioComunidade(${idComunidade}, ${idUsuario})">Remover usuário</a>`;
        }
    }).catch(() => falhou('Não foi possível remover o Adm agora.'));
}