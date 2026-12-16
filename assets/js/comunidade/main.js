const baseUrl = 'ws/';

// dono/Adm da comunidade ou admin do site: tira a publicação ou o comentário da página e manda para a aba Retidos
document.addEventListener('click', e => {
    const botao = e.target.closest('[data-action="reterPost"]');
    if (botao) reterPost(botao.closest('[data-post-id]'));
});

async function reterPost(item) {
    if (!await confirmar({ titulo: 'Reter para análise?', texto: 'O conteúdo sai da página até a moderação liberar.', botao: 'Reter', icone: 'bi-eye-slash', tipo: 'aviso' })) return;

    const formData = new FormData();
    formData.append('idPost', item.dataset.postId);

    fetch(`${baseUrl}comunidade/wsReterPost.php`, { method: 'POST', body: formData })
        .then(resposta => resposta.json())
        .then(data => {
            if (!data.sucess) return;
            // reteve a publicação aberta: não há mais o que ver aqui
            if (item.classList.contains('post-completo')) location.href = `comunidade.php?id=${document.getElementById('idComunidadeInput').value}`;
            else item.remove();
        })
        .catch(() => {});
}

// texto longo no feed: esmaece o fim
document.querySelectorAll('.comentario-limitado').forEach(el => {
    if (el.scrollHeight > el.clientHeight) el.classList.add('fadeFim');
});
