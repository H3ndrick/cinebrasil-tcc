// calendário de atividade do perfil: os meses já vêm prontos do PHP, as setas só trocam o visível
function ligarCalendario() {
    const caixa = document.getElementById('atividade');
    if (!caixa) return;
    if (caixa.dataset.ligado) return;
    caixa.dataset.ligado = '1';
    const meses = caixa.querySelectorAll('.atividade-mes');
    const [anterior, proximo] = caixa.querySelectorAll('button');
    let atual = meses.length - 1;
    const mostrar = i => {
        atual = i;
        meses.forEach((m, j) => { m.hidden = j !== i; });
        caixa.querySelector('strong').textContent = meses[i].dataset.mes;
        caixa.querySelector('small').textContent = meses[i].dataset.ano;
        anterior.disabled = i === 0;
        proximo.disabled = i === meses.length - 1;
    };
    anterior.addEventListener('click', () => mostrar(atual - 1));
    proximo.addEventListener('click', () => mostrar(atual + 1));
}
ligarCalendario();
document.addEventListener('partesTrocadas', ligarCalendario);
