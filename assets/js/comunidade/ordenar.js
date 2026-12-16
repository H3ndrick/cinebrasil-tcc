// abas "Mais relevantes" / "Recentes": reordena os itens da lista apontada por data-alvo.
// Relevância é o data-relevancia do item (membros, salvamentos) ou, sem ele, os upvotes
document.querySelectorAll('.analises-abas[data-alvo]').forEach(abas => {
    const lista = document.querySelector(abas.dataset.alvo);
    const votos = (item, tipo) => Number(item.querySelector(`.voto-${tipo} span`)?.textContent) || 0;

    const peso = item => Number(item.dataset.relevancia) || votos(item, 'up');

    const ordenar = ordem => {
        const itens = [...lista.querySelectorAll(':scope > [data-data]')];
        itens.sort((a, b) => ordem === 'recentes'
            ? b.dataset.data.localeCompare(a.dataset.data)
            // mais upvotes primeiro; empate: saldo e depois o mais novo
            : peso(b) - peso(a)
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
