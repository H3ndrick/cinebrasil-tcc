const baseUrl = 'ws/';

// O servidor busca título, sinopse e imagens no TMDb; basta o id
function cadastrarFilme(idFilme) {
    const formData = new FormData();
    formData.append('id', idFilme);

    fetch(`${baseUrl}filme/wsCreateFilme.php`, { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.idFilme) window.location.href = `filme.php?id=${data.idFilme}`;
            else alert(data.mensagem || 'Não foi possível abrir este filme.');
        })
        .catch(() => alert('Não foi possível abrir este filme.'));
}
