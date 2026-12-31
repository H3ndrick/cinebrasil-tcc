const baseUrl = 'ws/';

const btnCadastrar = document.getElementById('btnCadastrarComunidade');
const form = document.getElementById('formCadastroComunidade');

const capaInput = document.getElementById('capa');
const bannerInput = document.getElementById('banner');
const btnCancelarCapa = document.getElementById('btnCancelarCapa');
const btnCancelarBanner = document.getElementById('btnCancelarBanner');

const capaError = document.getElementById('capaError');
const bannerError = document.getElementById('bannerError');
const erroCadastro = document.getElementById('erroCadastro');

// ===== Função para validar arquivo de imagem =====
function validarImagem(input, errorDiv) {
    const file = input.files[0];
    if (!file) {
        errorDiv.textContent = '';
        return true;
    }

    const formatosPermitidos = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp', 'image/gif'];
    if (!formatosPermitidos.includes(file.type)) {
        errorDiv.textContent = 'Formato inválido. Envie uma imagem JPG, PNG ou WEBP.';
        input.value = '';
        return false;
    }
    if (file.size > 10 * 1024 * 1024) {
        errorDiv.textContent = 'A imagem pode ter no máximo 10 MB.';
        input.value = '';
        return false;
    }

    errorDiv.textContent = '';
    return true;
}

// confere já na escolha: ao recusar, o campo é limpo antes de a prévia (previewComunidade.js) ser desenhada
capaInput.addEventListener('change', () => validarImagem(capaInput, capaError));
bannerInput.addEventListener('change', () => validarImagem(bannerInput, bannerError));

// ===== Botões de cancelar (mantêm botão visível) =====
btnCancelarCapa.addEventListener('click', () => {
    capaInput.value = '';
    capaError.textContent = '';
});

btnCancelarBanner.addEventListener('click', () => {
    bannerInput.value = '';
    bannerError.textContent = '';
});

// ===== Envio do formulário =====
btnCadastrar.addEventListener('click', (e) => {
    e.preventDefault();
    erroCadastro.textContent = '';

    const titulo = form.titulo.value.trim();
    const descricao = form.descricao.value.trim();

    if (!titulo || !descricao) {
        erroCadastro.textContent = 'Preencha todos os campos obrigatórios.';
        return;
    }

    if (!validarImagem(capaInput, capaError) || !validarImagem(bannerInput, bannerError)) {
        erroCadastro.textContent = 'Corrija os erros de imagem antes de continuar.';
        return;
    }
    
    cadastrarComunidade();
    
});

function cadastrarComunidade(){
    let form = document.getElementById('formCadastroComunidade');
    let formData = new FormData(form);

    fetch(`${baseUrl}comunidade/wsCreateComunidade.php`, {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) throw new Error('Não foi possível cadastrar a comunidade.');
        return response.json();
    })
    .then(data => {
        if (data.sucess) {
            sucesso('Comunidade criada!', () => location.assign(`comunidade.php?id=${data.idComunidade}`));
        } else {
            erroCadastro.textContent = data.mensagem || 'Erro ao criar comunidade.';
        }
    })
    .catch(() => {
        erroCadastro.textContent = 'Erro no envio do formulário.';
    });
}
