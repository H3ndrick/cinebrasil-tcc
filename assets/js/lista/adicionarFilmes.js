// dono da lista: envia os filmes escolhidos na aba e recarrega para mostrá-los
document.addEventListener('filmesEscolhidos', e => {
    const formData = new FormData();
    formData.append('idLista', document.getElementById('idListaSeletor').value);
    e.detail.forEach(f => formData.append('filmes[]', f.id));

    const botao = document.getElementById('seletorConfirmar');
    botao.disabled = true;
    fetch('ws/lista/wsAdicionarFilmes.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => data.sucess ? location.reload() : falhou(data.mensagem))
        .catch(() => { botao.disabled = false; });
});
