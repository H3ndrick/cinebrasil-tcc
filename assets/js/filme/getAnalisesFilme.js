document.addEventListener('DOMContentLoaded', getAnalisesFilme);

let analisesFilme = [];
let ordemAnalises = 'relevantes';
const idLogadoAnalises = Number(document.getElementById('idUsuarioLogado').value) || 0;

const ordenacoes = {
    // mais upvotes primeiro; empate: saldo e depois a mais nova
    relevantes: (a, b) => b.up - a.up || (b.up - b.down) - (a.up - a.down) || b.criado_em.localeCompare(a.criado_em),
    recentes: (a, b) => b.criado_em.localeCompare(a.criado_em),
};

function quandoFoi(dataHora) {
    const data = new Date(dataHora.replace(' ', 'T'));
    const dias = Math.floor((Date.now() - data) / 864e5);
    if (dias < 1) return 'hoje';
    if (dias === 1) return 'ontem';
    if (dias < 30) return `há ${dias} dias`;
    return data.toLocaleDateString('pt-BR', { day: 'numeric', month: 'short', year: 'numeric' });
}

function htmlVotos(a) {
    const proprio = a.id_usuario === idLogadoAnalises;
    const dica = proprio ? ' title="Você não pode votar na sua análise"' : '';
    return `
        <div class="votos${proprio ? ' votos-proprio' : ''}" data-filme="${a.id_filme}" data-autor="${a.id_usuario}">
            <button type="button" class="voto voto-up${a.meu_voto === 1 ? ' ativo' : ''}" data-voto="1" aria-label="Upvote" aria-pressed="${a.meu_voto === 1}"${proprio ? ' disabled' : ''}${dica}>
                <i class="bi bi-arrow-up"></i><span>${a.up}</span>
            </button>
            <span class="votos-sep"></span>
            <button type="button" class="voto voto-down${a.meu_voto === -1 ? ' ativo' : ''}" data-voto="-1" aria-label="Downvote" aria-pressed="${a.meu_voto === -1}"${proprio ? ' disabled' : ''}${dica}>
                <i class="bi bi-arrow-down"></i><span>${a.down}</span>
            </button>
        </div>`;
}

function renderizarAnalises() {
    const container = document.getElementById('container-avaliacoes-filme');
    const isAdm = document.getElementById('isAdmInput').value;

    if (!analisesFilme.length) {
        container.innerHTML = '<p class="empty-note">Ninguém avaliou este filme ainda.</p>';
        return;
    }

    container.innerHTML = [...analisesFilme].sort(ordenacoes[ordemAnalises]).map(a => `
        <article class="analise-item" id="avaliacao-${a.id_filme}-${a.id_usuario}">
            <a href="perfil.php?id=${a.id_usuario}" class="analise-avatar-link"><img src="${esc(a.foto)}" alt="" class="analise-avatar${a.adm ? ' foto-adm' : ''}"></a>
            <div class="analise-corpo">
                <header>
                    <a href="perfil.php?id=${a.id_usuario}">${esc(a.username)}${a.selo}</a>
                    <time datetime="${esc(a.criado_em)}">${quandoFoi(a.criado_em)}</time>
                    ${a.id_usuario === idLogadoAnalises ? '<span class="analise-tag">Sua análise</span>' : ''}
                </header>
                ${gerarEstrelas(parseFloat(a.nota))}
                ${a.comentario ? `<p>${a.comentario_html}</p>` : ''}
                <footer>
                    ${htmlVotos(a)}
                    ${isAdm ? `<button type="button" class="analise-acao" onclick="reterAvaliacao(${a.id_filme}, ${a.id_usuario})"><i class="bi bi-eye-slash"></i> Reter</button>` : ''}
                    ${idLogadoAnalises && a.id_usuario !== idLogadoAnalises ? `<button type="button" class="analise-acao" data-denunciar="analise" data-id-filme="${a.id_filme}" data-id-autor="${a.id_usuario}" data-nome="${esc(a.username)}"><i class="bi bi-flag"></i> Denunciar</button>` : ''}
                </footer>
            </div>
        </article>
    `).join('');
}

function getAnalisesFilme() {
    const formData = new FormData();
    formData.append('idFilme', document.getElementById('inputIdFilme').value);

    fetch(`${baseUrl}filme/wsGetAnalisesFilme.php`, { method: 'POST', body: formData })
        .then(resposta => resposta.json())
        .then(data => {
            analisesFilme = data.analises.map(a => ({ ...a, up: Number(a.up), down: Number(a.down), meu_voto: Number(a.meu_voto) }));
            renderizarAnalises();

            // vindo de uma notificação (#avaliacao-filme-autor): rola até a avaliação e destaca
            const alvo = location.hash.startsWith('#avaliacao-') && document.getElementById(location.hash.slice(1));
            if (alvo) { alvo.scrollIntoView({ block: 'center' }); alvo.classList.add('destacado'); }

            const total = analisesFilme.length;
            const contagem = Array(10).fill(0); // 0,5 … 5 estrelas
            let soma = 0;
            analisesFilme.forEach(a => { const nota = parseFloat(a.nota); soma += nota; contagem[nota * 2 - 1]++; });

            document.getElementById('mediaAvaliacoes').textContent = total ? (soma / total).toFixed(1) : '–';
            document.getElementById('qntAnalisesTexto').textContent = total === 1 ? '1 análise' : `${total} análises`;

            const maior = Math.max(...contagem, 1);
            document.getElementById('histograma').innerHTML = contagem.map((n, i) =>
                `<span style="height:${Math.max(4, n / maior * 100)}%" title="${n} × ${((i + 1) / 2).toFixed(1)}★"></span>`
            ).join('');
        })
        .catch(() => {});
}

// abas: mais relevantes / recentes
document.querySelectorAll('.analises-abas button').forEach(aba => aba.addEventListener('click', () => {
    ordemAnalises = aba.dataset.ordem;
    document.querySelectorAll('.analises-abas button').forEach(b => b.setAttribute('aria-selected', b === aba));
    renderizarAnalises();
}));

// votos: atualiza na hora e desfaz se o servidor recusar
document.getElementById('container-avaliacoes-filme').addEventListener('click', e => {
    const botao = e.target.closest('.voto');
    if (!botao || botao.disabled) return;
    if (!idLogadoAnalises) { window.location.href = 'login.php'; return; }

    const caixa = botao.closest('.votos');
    const analise = analisesFilme.find(a => a.id_filme == caixa.dataset.filme && a.id_usuario == caixa.dataset.autor);
    const anterior = { up: analise.up, down: analise.down, meu_voto: analise.meu_voto };
    const voto = Number(botao.dataset.voto);

    if (analise.meu_voto === 1) analise.up--;
    if (analise.meu_voto === -1) analise.down--;
    analise.meu_voto = analise.meu_voto === voto ? 0 : voto;
    if (analise.meu_voto === 1) analise.up++;
    if (analise.meu_voto === -1) analise.down++;
    caixa.outerHTML = htmlVotos(analise);

    const formData = new FormData();
    formData.append('idFilme', analise.id_filme);
    formData.append('idAutor', analise.id_usuario);
    formData.append('voto', voto);

    fetch(`${baseUrl}filme/wsVotarAnalise.php`, { method: 'POST', body: formData })
        .then(resposta => resposta.json())
        .then(data => { if (!data.success) throw new Error(data.mensagem); })
        .catch(erro => {
            Object.assign(analise, anterior);
            const atual = document.querySelector(`.votos[data-filme="${analise.id_filme}"][data-autor="${analise.id_usuario}"]`);
            atual.outerHTML = htmlVotos(analise);
            const rodape = document.querySelector(`#avaliacao-${analise.id_filme}-${analise.id_usuario} footer`);
            rodape.querySelector('.votos-erro')?.remove();
            rodape.insertAdjacentHTML('beforeend', `<span class="votos-erro" role="alert">${esc(erro.message || 'Não foi possível votar agora.')}</span>`);
        });
});
