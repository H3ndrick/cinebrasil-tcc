const baseUrl = 'ws/';

const btnEditar = document.getElementById('btnEditarComunidade');
const formEditarComunidade = document.getElementById('formEditarComunidade');

const capaInput = document.querySelector('input[name="capa"]');
const bannerInput = document.querySelector('input[name="banner"]');
const btnCancelarCapa = document.getElementById('btnCancelarCapa');
const btnCancelarBanner = document.getElementById('btnCancelarBanner');

const capaError = document.getElementById('capaError');
const bannerError = document.getElementById('bannerError');

function validarImagem(input, errorDiv) {
    errorDiv.textContent = '';
    const files = Array.from(input.files);
    if (files.length === 0) return true;

    for (let file of files) {
        const erro = !/\.(jpe?g|png|webp|gif)$/i.test(file.name) ? `Arquivo inválido: ${file.name}. Use JPG, PNG ou WEBP.`
            : file.size > 10 * 1024 * 1024 ? 'A imagem pode ter no máximo 10 MB.' : '';
        if (erro) {
            errorDiv.textContent = erro;
            input.value = '';
            return false;
        }
    }
    return true;
}

capaInput.addEventListener('change', () => validarImagem(capaInput, capaError));
bannerInput.addEventListener('change', () => validarImagem(bannerInput, bannerError));

btnCancelarCapa.addEventListener('click', () => {
    capaInput.value = '';
    capaError.textContent = '';
});

btnCancelarBanner.addEventListener('click', () => {
    bannerInput.value = '';
    bannerError.textContent = '';
});

btnEditar.addEventListener('click', async e => {
    e.preventDefault();

    const titulo = document.querySelector('input[name="titulo"]').value.trim();
    const descricao = document.querySelector('textarea[name="descricao"]').value.trim();

    const capaValida = validarImagem(capaInput, capaError);
    const bannerValido = validarImagem(bannerInput, bannerError);

    if (!capaValida || !bannerValido) return;
    if (!await confirmar({ titulo: 'Salvar as alterações da comunidade?', botao: 'Salvar', icone: 'bi-check2' })) return;

    const formData = new FormData(formEditarComunidade);

    fetch(`${baseUrl}comunidade/wsEditComunidade.php`, {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) throw new Error('Erro ao editar comunidade.');
        return response.json();
    })
    .then(data => {
        if (!data.sucess) return falhou(data.mensagem);
        sucesso('Comunidade salva!', () => location.replace(`comunidade.php?id=${formData.get('idComunidade')}`));
    })
    .catch(() => falhou('Não foi possível salvar a comunidade agora. Tente de novo.'));
});
