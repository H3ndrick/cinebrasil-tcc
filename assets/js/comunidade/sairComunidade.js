if(document.getElementById('btnSair')){
    document.getElementById('btnSair').addEventListener('click', (e) => {
        e.preventDefault();
        
        sairDaComunidade();
    });
}

async function sairDaComunidade(){
    if (!await confirmar({ titulo: 'Sair da comunidade?', texto: 'Para voltar a publicar, você precisa entrar de novo.', botao: 'Sair', icone: 'bi-box-arrow-right', tipo: 'perigo' })) return;

    let formData = new FormData();
    formData.append('idComunidade', document.getElementById('inputIdComunidade').value);

    fetch(`${baseUrl}comunidade/wsSairComunidade.php`, {
        'method' : 'POST',
        'body' : formData
    }).then(response => {
        if(!response.ok){
            throw new Error('Não foi possível siar da comunidade.');
        }
        return response.json();
    })
    .then(data => {
        window.location.reload(false);
        return;
    }).catch(error => {
        return;
    });
}