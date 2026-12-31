// Direção e elenco de filme cadastrado à mão: o admin escolhe pessoas do TMDb (as mesmas das páginas /pessoa/…).
// Cada campo .creditos-campo guarda a lista em JSON no input hidden: [{id, nome, personagem}]
document.querySelectorAll('.creditos-campo').forEach(campo => {
    const comPersonagem = campo.dataset.personagem === '1';
    const hidden = campo.querySelector('input[type="hidden"]');
    const chips = campo.querySelector('.creditos-chips');
    const busca = campo.querySelector('input[type="search"]');
    const resultados = campo.querySelector('.creditos-resultados');
    let lista = [];
    try { lista = JSON.parse(hidden.value || '[]'); } catch { lista = []; }

    function desenhar() {
        hidden.value = JSON.stringify(lista);
        chips.innerHTML = lista.map((p, i) => `
            <span class="credito-chip" data-i="${i}">
                <a href="pessoa/${p.id}" target="_blank" rel="noopener">${esc(p.nome)}</a>
                ${comPersonagem ? `<input type="text" maxlength="100" placeholder="Personagem" value="${esc(p.personagem || '')}" aria-label="Personagem de ${esc(p.nome)}">` : ''}
                <button type="button" aria-label="Remover ${esc(p.nome)}"><i class="bi bi-x-lg"></i></button>
            </span>`).join('');
    }
    chips.addEventListener('input', e => {
        const i = e.target.closest('.credito-chip')?.dataset.i;
        if (i !== undefined && e.target.matches('input')) { lista[i].personagem = e.target.value.slice(0, 100); hidden.value = JSON.stringify(lista); }
    });
    chips.addEventListener('click', e => {
        const i = e.target.closest('.credito-chip button') && e.target.closest('.credito-chip').dataset.i;
        if (i !== null && i !== undefined && i !== false) { lista.splice(i, 1); desenhar(); }
    });

    let espera;
    busca.addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(async () => {
            const q = busca.value.trim();
            if (q.length < 2) return resultados.innerHTML = '';
            const tirar = resultados.children.length ? () => {} : esqueletoEspera(resultados, 'achado', 3, 'tmdb-resultados');
            let r;
            try { r = await (await fetch(`ws/filme/wsAdminFilme.php?pessoa=${encodeURIComponent(q)}`)).json(); }
            catch { return resultados.innerHTML = '<li class="convidar-vazio">Não foi possível buscar agora.</li>'; }
            finally { tirar(); }
            resultados.innerHTML = (r.pessoas || []).map(p => `
                <li>
                    ${p.foto ? `<img src="${esc(p.foto)}" alt="">` : '<span class="tmdb-sem-capa"><i class="bi bi-person"></i></span>'}
                    <span><strong>${esc(p.nome)}</strong><small>${esc(p.departamento)}</small></span>
                    <button type="button" class="btn btn-primary btn-sm" data-id="${p.id}" data-nome="${esc(p.nome)}" data-foto="${esc(p.foto || '')}">Adicionar</button>
                </li>`).join('') || '<li class="convidar-vazio">Ninguém encontrado.</li>';
        }, 300);
    });
    busca.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); }); // Enter não envia o formulário
    resultados.addEventListener('click', e => {
        const b = e.target.closest('[data-id]');
        if (!b) return;
        if (!lista.some(p => p.id == b.dataset.id) && lista.length < 40) lista.push({ id: +b.dataset.id, nome: b.dataset.nome, personagem: '', foto: b.dataset.foto || null });
        busca.value = ''; resultados.innerHTML = '';
        desenhar();
    });
    desenhar();
});
