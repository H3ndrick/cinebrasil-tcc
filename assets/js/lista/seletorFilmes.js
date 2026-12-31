// aba de escolher filmes: busca sem acento, marca/desmarca e avisa a página com o evento "filmesEscolhidos"
(() => {
    const modal = document.getElementById('modalSeletorFilmes');
    if (!modal) return;
    const itens = [...modal.querySelectorAll('.seletor-filme')];
    const busca = document.getElementById('buscaSeletor');
    const confirmar = document.getElementById('seletorConfirmar');
    const semAcento = t => t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

    const escolhidos = () => itens.filter(i => !i.disabled && i.getAttribute('aria-pressed') === 'true');

    function contar() {
        const n = escolhidos().length;
        document.getElementById('seletorQnt').textContent = n ? `${n} ${n === 1 ? 'filme selecionado' : 'filmes selecionados'}` : 'Nenhum filme selecionado';
        // na criação dá para confirmar zero filmes (desfaz a escolha); na lista pronta, não
        confirmar.disabled = n === 0 && !modal.dataset.permitirVazio;
    }

    busca.addEventListener('input', () => {
        const termo = semAcento(busca.value.trim());
        let visiveis = 0;
        itens.forEach(i => { i.hidden = !semAcento(i.dataset.busca).includes(termo); if (!i.hidden) visiveis++; });
        document.getElementById('seletorVazio').hidden = visiveis > 0;
    });

    modal.addEventListener('click', e => {
        const item = e.target.closest('.seletor-filme');
        if (!item || item.disabled) return;
        item.setAttribute('aria-pressed', item.getAttribute('aria-pressed') !== 'true');
        contar();
    });

    modal.addEventListener('shown.bs.modal', () => busca.focus());

    confirmar.addEventListener('click', () => {
        const selecionados = escolhidos().map(i => ({ id: i.dataset.id, titulo: i.querySelector('.seletor-nome').firstChild.textContent, capa: i.querySelector('img').src }));
        document.dispatchEvent(new CustomEvent('filmesEscolhidos', { detail: selecionados }));
    });

    contar();
    document.addEventListener('partesTrocadas', contar); // os adicionados saem da conta
})();
