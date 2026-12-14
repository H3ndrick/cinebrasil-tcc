// prévia ao vivo do card da comunidade enquanto o formulário é preenchido.
// Na edição, data-atual na zona de upload guarda a imagem que já existe.
const vazio = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
const urls = {};

function ligarTexto(idCampo, idAlvo, padrao) {
    const campo = document.getElementById(idCampo);
    const alvo = document.getElementById(idAlvo);
    campo.addEventListener('input', () => { alvo.textContent = campo.value.trim() || padrao; });
}
ligarTexto('titulo', 'previewTitulo', 'Nome da comunidade');
ligarTexto('descricao', 'previewDescricao', 'A descrição aparece aqui.');

function ligarImagem(idInput, idRemover, aplicar) {
    const input = document.getElementById(idInput);
    const remover = document.getElementById(idRemover);
    const zona = input.closest('.upload-zona');
    const rotulo = zona.querySelector('strong');
    const textoOriginal = rotulo.textContent;

    const atualizar = () => {
        const arquivo = input.files[0];
        if (urls[idInput]) URL.revokeObjectURL(urls[idInput]);
        urls[idInput] = arquivo ? URL.createObjectURL(arquivo) : null;
        const imagem = urls[idInput] || zona.dataset.atual || null;
        aplicar(imagem);
        zona.classList.toggle('preenchida', !!imagem);
        zona.style.backgroundImage = imagem ? `url('${imagem}')` : '';
        rotulo.textContent = arquivo ? arquivo.name : textoOriginal;
        remover.hidden = !arquivo;
    };
    input.addEventListener('change', atualizar);
    atualizar();
    remover.addEventListener('click', atualizar); // createComunidade.js já limpou o campo
}
ligarImagem('capa', 'btnCancelarCapa', url => { document.getElementById('previewCapa').src = url || vazio; });
ligarImagem('banner', 'btnCancelarBanner', url => { document.getElementById('previewBanner').style.backgroundImage = url ? `url('${url}')` : ''; });
