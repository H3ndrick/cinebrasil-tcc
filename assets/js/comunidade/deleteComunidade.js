function deleteComunidade(idComunidade){
    let formData = new FormData();
    formData.append('idComunidade', idComunidade); 

    fetch(`${baseUrl}comunidade/wsDeleteComunidade.php`, {
        'method' : 'POST', 
        'body' : formData
    }).then(response => {
        if(!response.ok){
            throw new Error('Não foi possível excluir a comunidade.')
        }
        return response.json(); 
    })
    .then(data => {
        if (!data.success) return falhou(data.mensagem);
        window.location.href = `comunidades.php`;
    }).catch(() => falhou('Não foi possível excluir a comunidade agora.'));
}