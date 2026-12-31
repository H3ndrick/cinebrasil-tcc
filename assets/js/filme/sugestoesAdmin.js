// Sugestões (dispensar / adicionar) e cadastro de filmes pelo admin
const janelaSugestoes = document.getElementById('janelaSugestoes');
const abasSug = abasDeslizantes(document.getElementById('abasSugestoes'), janelaSugestoes);
abasSug.pular(+janelaSugestoes.dataset.aba || 0);

const enviar = async (url, dados) => (await fetch(url, { method: 'POST', body: dados })).json();
const aviso = document.getElementById('avisoSugestao');
const campoBusca = document.getElementById('buscaTmdb');
const resultados = document.getElementById('resultadosTmdb');
let sugestaoAtual = null; // sugestão sendo atendida: o filme adicionado a fecha e avisa quem sugeriu

function atualizarContagem() {
    const resto = document.querySelectorAll('.sugestao-card').length;
    document.getElementById('qntSugestoes').textContent = resto;
    document.getElementById('semSugestoes').hidden = resto > 0;
}

document.getElementById('listaSugestoes').addEventListener('click', async e => {
    const card = e.target.closest('.sugestao-card');
    if (!card) return;
    if (e.target.closest('[data-dispensar]')) {
        if (!await confirmar({ titulo: `Dispensar “${card.dataset.titulo}”?`, botao: 'Dispensar', icone: 'bi-x-lg' })) return;
        const dados = new FormData();
        dados.append('acao', 'dispensar');
        dados.append('id', card.dataset.id);
        const r = await enviar('ws/feed/wsSugestao.php', dados);
        if (!r.sucess) return falhou(r.mensagem);
        card.remove();
        atualizarContagem();
    }
    if (e.target.closest('[data-atender]')) {
        sugestaoAtual = card.dataset.id;
        aviso.querySelector('span').textContent = `Atendendo a sugestão “${card.dataset.titulo}”`;
        aviso.hidden = false;
        campoBusca.value = card.dataset.titulo;
        document.getElementById('manualTitulo').value = card.dataset.titulo;
        if (card.dataset.ano) document.getElementById('manualData').value = `${card.dataset.ano}-01-01`;
        abasSug.ir(1);
        buscar();
    }
});
// reportes de filme: OK (nada a mudar) ou excluir o filme; editar abre a página do filme
document.getElementById('listaReportes').addEventListener('click', async e => {
    const b = e.target.closest('[data-reporte]');
    if (!b) return;
    const card = b.closest('.reporte-card');
    const excluir = b.dataset.reporte === 'excluir';
    const ok = excluir
        ? await confirmar({ titulo: `Excluir “${card.dataset.titulo}”?`, texto: 'Some do catálogo com as avaliações e sai de todas as listas. Ele não volta pela busca do TMDb.', botao: 'Excluir', icone: 'bi-trash3', tipo: 'perigo' })
        : await confirmar({ titulo: `Está tudo certo com “${card.dataset.titulo}”?`, texto: 'Os reportes são fechados e o filme fica como está.', botao: 'OK', icone: 'bi-check-lg' });
    if (!ok) return;
    const dados = new FormData();
    dados.append('acao', excluir ? 'excluir' : 'ok');
    dados.append(excluir ? 'id' : 'idFilme', card.dataset.id);
    const r = await enviar(excluir ? 'ws/filme/wsAdminFilme.php' : 'ws/filme/wsReportarFilme.php', dados);
    if (!r.sucess) return falhou(r.mensagem);
    card.remove();
    const resto = document.querySelectorAll('.reporte-card').length;
    document.getElementById('qntReportes').textContent = resto;
    document.getElementById('semReportes').hidden = resto > 0;
});

aviso.querySelector('.btn-close').addEventListener('click', () => { sugestaoAtual = null; aviso.hidden = true; });

let espera;
async function buscar() {
    const q = campoBusca.value.trim();
    if (!q) return resultados.innerHTML = '';
    const tirar = resultados.children.length ? () => {} : esqueletoEspera(resultados, 'achado', 3, 'tmdb-resultados');
    let r;
    try { r = await (await fetch(`ws/filme/wsAdminFilme.php?q=${encodeURIComponent(q)}`)).json(); }
    catch { return resultados.innerHTML = '<li class="convidar-vazio">Não foi possível buscar agora.</li>'; }
    finally { tirar(); }
    resultados.innerHTML = (r.filmes || []).map(f => `
        <li>
            ${f.capa ? `<img src="${esc(f.capa)}" alt="">` : '<span class="tmdb-sem-capa"><i class="bi bi-film"></i></span>'}
            <span><strong>${esc(f.titulo)}</strong><small>${esc(f.ano || 'sem data')}</small></span>
            ${f.noCatalogo ? `<a class="btn btn-pilula btn-neutro btn-sm" href="filme.php?id=${f.id}">No catálogo</a>`
                : `<button type="button" class="btn btn-primary btn-sm" data-tmdb="${f.id}">Adicionar</button>`}
        </li>`).join('') || '<li class="convidar-vazio">Nada encontrado no TMDb. Use o cadastro à mão abaixo.</li>';
}
campoBusca.addEventListener('input', () => { clearTimeout(espera); espera = setTimeout(buscar, 300); });
document.getElementById('formBuscaTmdb').addEventListener('submit', e => { e.preventDefault(); buscar(); });

async function adicionado(r) {
    if (!r.sucess) return false;
    if (sugestaoAtual) document.querySelector(`.sugestao-card[data-id="${sugestaoAtual}"]`)?.remove();
    location.href = `filme.php?id=${r.idFilme}`;
    return true;
}

resultados.addEventListener('click', async e => {
    const b = e.target.closest('[data-tmdb]');
    if (!b) return;
    b.disabled = true;
    const dados = new FormData();
    dados.append('acao', 'tmdb');
    dados.append('id', b.dataset.tmdb);
    if (sugestaoAtual) dados.append('sugestao', sugestaoAtual);
    const r = await enviar('ws/filme/wsAdminFilme.php', dados);
    if (!await adicionado(r)) { falhou(r.mensagem); b.disabled = false; }
});

document.getElementById('formManual').addEventListener('submit', async e => {
    e.preventDefault();
    const botao = e.target.querySelector('[type="submit"]');
    botao.disabled = true;
    const dados = new FormData(e.target);
    dados.append('acao', 'manual');
    if (sugestaoAtual) dados.append('sugestao', sugestaoAtual);
    const r = await enviar('ws/filme/wsAdminFilme.php', dados);
    if (!await adicionado(r)) { document.getElementById('erroManual').textContent = r.mensagem; botao.disabled = false; }
});
