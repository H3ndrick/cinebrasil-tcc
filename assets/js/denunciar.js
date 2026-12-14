// Denúncia de perfil, avaliação ou publicação/comentário. O botão leva o alvo:
// data-denunciar="usuario|post|analise" data-nome="..." e data-id-usuario | data-id-post | data-id-filme + data-id-autor
(() => {
    const modal = document.getElementById('modalDenunciar');
    if (!modal) return;
    const form = document.getElementById('formDenuncia');
    const enviada = modal.querySelector('.denuncia-enviada');
    const erro = document.getElementById('denunciaErro');
    const botao = document.getElementById('btnEnviarDenuncia');
    let alvo = null;

    document.addEventListener('click', e => {
        const b = e.target.closest('[data-denunciar]');
        if (!b) return;
        alvo = { tipo: b.dataset.denunciar, idUsuario: b.dataset.idUsuario, idPost: b.dataset.idPost, idFilme: b.dataset.idFilme, idAutor: b.dataset.idAutor, idFeed: b.dataset.idFeed };
        const rotulo = { usuario: '', post: 'comentário de ', analise: 'avaliação de ', feed: 'post de ' }[alvo.tipo];
        modal.querySelector('.modal-title span').textContent = `Denunciar ${rotulo}${b.dataset.nome}`;
        // "perfil falso" só faz sentido para perfis
        modal.querySelector('[data-motivo="falso"]').hidden = alvo.tipo !== 'usuario';
        form.reset();
        form.hidden = false;
        enviada.hidden = true;
        erro.textContent = '';
        botao.disabled = false;
        bootstrap.Modal.getOrCreateInstance(modal).show();
    });

    form.addEventListener('submit', async e => {
        e.preventDefault();
        const motivo = form.querySelector('input[name="motivo"]:checked')?.value;
        const detalhes = document.getElementById('denunciaDetalhes').value.trim();
        if (!motivo) return erro.textContent = 'Escolha um motivo.';
        if (motivo === 'outro' && !detalhes) return erro.textContent = 'Conte rapidamente o que aconteceu.';
        erro.textContent = '';
        botao.disabled = true;
        const dados = new FormData();
        Object.entries({ ...alvo, motivo, detalhes }).forEach(([k, v]) => v !== undefined && dados.append(k, v));
        try {
            const r = await (await fetch('ws/usuario/wsDenunciar.php', { method: 'POST', body: dados })).json();
            if (!r.sucess) throw new Error(r.mensagem);
            form.hidden = true;
            enviada.hidden = false;
        } catch (err) {
            erro.textContent = err.message || 'Não foi possível enviar a denúncia agora.';
            botao.disabled = false;
        }
    });
})();
