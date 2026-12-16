const baseUrl = 'ws/';

const notaInput = document.getElementById('notaAvaliacao');
const notaTexto = document.getElementById('notaTexto');
const formatarNota = nota => nota ? nota.toFixed(1) : '–';

const preenchimento = (nota, i) => Math.max(0, Math.min(1, nota - i)) * 100;

function pintarEstrelas(estrelas, nota) {
    estrelas.forEach((estrela, i) => estrela.style.setProperty('--p', preenchimento(nota, i) + '%'));
}

// metade esquerda da estrela = meia nota
function notaDoMouse(estrela, evento) {
    const caixa = estrela.getBoundingClientRect();
    const valor = parseFloat(estrela.dataset.value);
    return evento.clientX - caixa.left < caixa.width / 2 ? valor - 0.5 : valor;
}

function seletorEstrelas(container, aoPassar, aoEscolher) {
    if (!container) return;
    const estrelas = container.querySelectorAll('.est');
    estrelas.forEach(estrela => {
        estrela.addEventListener('mousemove', e => { const n = notaDoMouse(estrela, e); pintarEstrelas(estrelas, n); aoPassar(n); });
        estrela.addEventListener('click', e => aoEscolher(notaDoMouse(estrela, e)));
    });
    container.addEventListener('mouseleave', () => { pintarEstrelas(estrelas, Number(notaInput?.value) || 0); aoPassar(null); });
}

const estrelasModal = document.querySelectorAll('#star-rating .est');
function escolherNota(nota) {
    notaInput.value = nota;
    notaTexto.textContent = formatarNota(nota);
    pintarEstrelas(estrelasModal, nota);
}

// estrelas do modal
seletorEstrelas(document.getElementById('star-rating'),
    n => { notaTexto.textContent = formatarNota(n ?? Number(notaInput.value)); },
    escolherNota);

// estrelas do painel: escolher a nota já abre o modal com ela marcada
const dicaRapida = document.getElementById('dicaNotaRapida');
seletorEstrelas(document.getElementById('star-rating-rapido'),
    n => { dicaRapida.textContent = n ? `${formatarNota(n)} de 5` : ''; },
    nota => {
        escolherNota(nota);
        bootstrap.Modal.getOrCreateInstance('#modalAvaliarFilme').show();
    });

document.getElementById('modalAvaliarFilme')?.addEventListener('shown.bs.modal', () => document.getElementById('comentarioAvaliacao').focus());

const comentario = document.getElementById('comentarioAvaliacao');
const contar = () => { document.getElementById('contadorAvaliacao').textContent = `${comentario.value.length}/255`; };
comentario?.addEventListener('input', contar);

// edição: o modal já vem preenchido com a análise atual
if (notaInput?.value) { escolherNota(Number(notaInput.value)); contar(); }

document.getElementById('formAvaliarFilme')?.addEventListener('submit', async e => {
    e.preventDefault();
    const form = e.target;
    const erro = document.getElementById('erroAvaliacao');

    if (!notaInput.value) {
        erro.textContent = 'Escolha uma nota.';
        return;
    }

    if (form.dataset.edicao && !await confirmar({ titulo: 'Salvar as alterações da avaliação?', botao: 'Salvar', icone: 'bi-check2' })) return;

    const ws = form.dataset.edicao ? 'wsEditarAnalises.php' : 'wsCreateAnalise.php';
    fetch(`${baseUrl}filme/${ws}`, { method: 'POST', body: new FormData(form) })
        .then(resposta => resposta.json())
        .then(data => {
            if (data.sucess || data.success) sucesso(form.dataset.edicao ? 'Avaliação atualizada!' : 'Avaliação publicada!', () => location.reload());
            else erro.textContent = data.mensagem;
        })
        .catch(() => { erro.textContent = 'Não foi possível publicar agora.'; });
});

function gerarEstrelas(nota) {
    let html = '';
    for (let i = 0; i < 5; i++) html += `<span class="est" style="--p:${preenchimento(nota, i)}%"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i></span>`;
    return `<span class="estrelas" aria-label="${formatarNota(nota)} de 5">${html}</span>`;
}
