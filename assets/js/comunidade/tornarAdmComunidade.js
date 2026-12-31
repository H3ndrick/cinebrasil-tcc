const baseUrl = 'ws/';

async function tornarAdmComunidade(idComunidade, idUsuario, isDono){
    const ok = await confirmar({ titulo: `Tornar ${document.querySelector(`#tr-usuario-${idUsuario} .membro-nome`)?.textContent ?? 'este membro'} Adm?`, texto: 'Adms removem membros e moderam publicações e comentários.', botao: 'Tornar Adm', icone: 'bi-shield-check' });
    if (!ok) return;

    let formData = new FormData();
    formData.append('idComunidade', idComunidade);
    formData.append('idUsuario', idUsuario);

    fetch(`${baseUrl}comunidade/wsTornarAdmComunidade.php`, {
        'method' : 'POST',
        'body' : formData
    }).then(response => {
        if(!response.ok){
            throw new Error('Não foi possível transformar o usuário em ADM da comunidade.');
        }

        return response.json();
    })
    .then(data => {

        if(!data.sucess) falhou(data.mensagem);
        else {
            document.getElementById(`role-usuario-${idUsuario}`).innerHTML = `
                <span class="badge rounded-pill tag-adm">Adm</span>
            `;
            document.getElementById(`gerenciar-usuario-${idUsuario}`).innerHTML =
                (isDono ? `<a href="#" onclick="tornarDono(${idComunidade}, ${idUsuario})">Tornar dono</a>` : '')
                + `<a href="#" onclick="removerAdmComunidade(${idComunidade}, ${idUsuario}, ${isDono})">Remover Adm</a>`;
        }
    }).catch(() => falhou('Não foi possível tornar Adm agora.'));
}
