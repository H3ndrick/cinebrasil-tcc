function deleteAnalise() {
    fetch(`${baseUrl}filme/wsDeleteAnalise.php`, { method: 'POST', body: new FormData(document.getElementById('formExcluirAnalise')) })
        .then(resposta => resposta.json())
        .then(data => { if (data.sucess) window.location.reload(); })
        .catch(() => {});
}
