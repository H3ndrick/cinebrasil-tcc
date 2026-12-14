function reterAvaliacao(idFilme, idUsuario){
    let formData = new FormData();

    formData.append('idFilme', idFilme);
    formData.append('idUsuario', idUsuario);

    fetch(`${baseUrl}filme/wsReterAvaliacao.php`, {
        'method' : 'POST',
        'body' : formData
    }).then(response => {
        if(!response.ok){
            throw new Error('Não foi possível reter a avaliacao para análise.');
        }
        return response.json();
    })
    .then(data => {
        document.getElementById('container-avaliacoes-filme').removeChild(document.getElementById(`avaliacao-${data.idFilme}-${data.idUsuario}`));
        return;
    }).catch(error => {
        return error;
    });
}
