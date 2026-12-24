async function removerAdm(id){
    const nome = document.querySelector(`#tr-usuario-${id} .membro-nome`)?.textContent ?? 'este membro';
    if (!await confirmar({ titulo: `Remover o cargo de Adm de ${nome}?`, texto: 'A conta continua, sem poderes de administração do site.', botao: 'Remover Adm', icone: 'bi-shield-x', tipo: 'perigo' })) return;

    let formData = new FormData();
    formData.append('idUsuario', id);

    fetch(`${baseUrl}usuario/wsRemoverAdm.php`, {
        'method' : 'POST',
        'body' : formData
    }).then(response => {
        if(!response.ok){
            throw new Error('Não foi possível remover o ADM do usuário.');
        }

        return response.json();
    })
    .then(data => {
        if(!data.sucess) falhou(data.mensagem);
        else {
            document.getElementById(`role-usuario-${id}`).innerHTML = `
                <span class="badge rounded-pill tag-usuario">Usuário</span>
            `;
            document.getElementById(`gerenciar-usuario-${id}`).innerHTML = `<a href="#" class="" onclick="tornarAdm(${id})">Tornar Adm</a>`;
        }
    }).catch(() => falhou('Não foi possível remover o Adm agora.'));
}