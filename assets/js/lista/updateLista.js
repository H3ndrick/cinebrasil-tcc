const baseUrl = 'ws/';
const btnEditar = document.getElementById('btnEditarLista');

btnEditar.addEventListener('click', () => {
    atualizar();
});

async function atualizar(){
    if (!await confirmar({ titulo: 'Salvar as alterações da lista?', botao: 'Salvar', icone: 'bi-check2' })) return;

    let form = document.getElementById('formEditarLista');
    let formData = new FormData(form);

    fetch(`${baseUrl}lista/wsUpdateLista.php`, {
        'method' : 'POST',
        'body' : formData
    }).then(response => {
        if(!response.ok){
            throw new Error('Não foi possível editar a lista.');
        }

        return response.json();
    })
    .then(data => {

        if(data.sucess){
            sucesso('Lista salva!', () => location.replace(`lista.php?id=${data.id}`));
        } else{
            document.getElementById('erroCadastro').innerText = data.mensagem;
        }
    }).catch(error => {
        return;
    });
}