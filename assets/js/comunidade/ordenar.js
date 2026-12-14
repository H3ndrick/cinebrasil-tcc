// abas "Mais relevantes" / "Recentes": reordena os itens da lista apontada por data-alvo
document.querySelectorAll('.analises-abas[data-alvo]').forEach(abas => {
    const lista = document.querySelector(abas.dataset.alvo);
    const votos = (item, tipo) => Number(item.querySelector(`.voto-${tipo} span`)?.textContent) || 0;

    const ordenar = ordem => {
        const itens = [...lista.querySelectorAll(':scope > [data-data]')];
        itens.sort((a, b) => ordem === 'recentes'
            ? b.dataset.data.localeCompare(a.dataset.data)
            // mais upvotes primeiro; empate: saldo e depois o mais novo
            : votos(b, 'up') - votos(a, 'up')
                || (votos(b, 'up') - votos(b, 'down')) - (votos(a, 'up') - votos(a, 'down'))
                || b.dataset.data.localeCompare(a.dataset.data));
        lista.append(...itens);
    };

    abas.addEventListener('click', e => {
        const aba = e.target.closest('button');
        if (!aba) return;
        abas.querySelectorAll('button').forEach(b => b.setAttribute('aria-selected', b === aba));
        ordenar(aba.dataset.ordem);
    });
    ordenar(abas.querySelector('[aria-selected="true"]').dataset.ordem);
});
