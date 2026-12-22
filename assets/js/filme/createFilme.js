const baseUrl = 'ws/';

// O servidor busca título, sinopse e imagens no TMDb; basta o id
function cadastrarFilme(idFilme) {
    navegando('filme.php'); // o servidor busca o filme no TMDb antes de responder: o esqueleto já aparece
    const formData = new FormData();
    formData.append('id', idFilme);

    fetch(`${baseUrl}filme/wsCreateFilme.php`, { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.idFilme) window.location.href = `filme.php?id=${data.idFilme}`;
            else falhou(data.mensagem || 'Não foi possível abrir este filme.');
        })
        .catch(() => falhou('Não foi possível abrir este filme.'));
}
