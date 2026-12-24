// Busca de pessoas para convidar (#convidarUsuario + #convidarLista[data-comunidade]): resultados enquanto digita,
// cada um com o próprio botão. Usado no modal da comunidade e na aba Membros do gerenciar.
(() => {
    const campo = document.getElementById('convidarUsuario');
    const lista = document.getElementById('convidarLista');
    if (!campo || !lista) return;
    const ID = lista.dataset.comunidade;
    let espera;
    campo.closest('form')?.addEventListener('submit', e => e.preventDefault());
    campo.addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(async () => {
            const q = campo.value.trim();
            if (!q) return lista.innerHTML = '';
            const r = await (await fetch(`ws/comunidade/wsConvidarComunidade.php?idComunidade=${ID}&q=${encodeURIComponent(q)}`)).json();
            lista.innerHTML = (r.usuarios || []).map(u => `
                <li>
                    <img src="${esc(u.foto)}" alt=""><strong>${esc(u.username)}</strong>
                    ${Number(u.convidado) ? '<span class="convidar-feito"><i class="bi bi-check2"></i> Convidado</span>'
                        : `<button type="button" class="btn btn-primary btn-sm" data-convidar="${esc(u.username)}">Convidar</button>`}
                </li>`).join('') || '<li class="convidar-vazio">Ninguém encontrado (membros não aparecem)</li>';
        }, 200);
    });
    lista.addEventListener('click', async e => {
        const b = e.target.closest('[data-convidar]');
        if (!b) return;
        b.disabled = true;
        const dados = new FormData();
        dados.append('idComunidade', ID);
        dados.append('usuario', b.dataset.convidar);
        const r = await fetch('ws/comunidade/wsConvidarComunidade.php', { method: 'POST', body: dados }).then(x => x.json()).catch(() => ({ mensagem: 'Não foi possível convidar agora.' }));
        b.outerHTML = r.sucess ? '<span class="convidar-feito"><i class="bi bi-check2"></i> Convidado</span>' : `<span class="text-danger small">${esc(r.mensagem)}</span>`;
    });
    document.getElementById('modalConvidar')?.addEventListener('shown.bs.modal', () => campo.focus());
})();
