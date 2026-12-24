const baseUrl = 'ws/';


async function tornarAdm(id){
    const ok = await confirmar({ titulo: `Tornar ${document.querySelector(`#tr-usuario-${id} .membro-nome`)?.textContent ?? 'este membro'} Adm do site?`, texto: 'Admins do site moderam todo o conteúdo e gerenciam usuários.', botao: 'Tornar Adm', icone: 'bi-shield-check' });
    if (!ok) return;

    let formData = new FormData();
    formData.append('idUsuario', id);

    fetch(`${baseUrl}usuario/wsTornarAdm.php`, {
        'method' : 'POST',
        'body' : formData
    }).then(response => {
        if(!response.ok){
            throw new Error('Não foi possível transformar o usuário em ADM.');
        }

        return response.json();
    })
    .then(data => {

        if(!data.sucess) falhou(data.mensagem);
        else {
            document.getElementById(`role-usuario-${id}`).innerHTML = `
                <span class="badge rounded-pill tag-adm">Adm</span>
            `;
            document.getElementById(`gerenciar-usuario-${id}`).innerHTML = `<a href="#" class="" onclick="removerAdm(${id})">Remover Adm</a>`;
        }
    }).catch(() => falhou('Não foi possível tornar Adm agora.'));
}