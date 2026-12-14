// login/cadastro: olho para mostrar a senha e prévia da foto no avatar
document.querySelectorAll('.mostrar-senha').forEach(botao => botao.addEventListener('click', () => {
    const campo = botao.parentElement.querySelector('input');
    const mostrar = campo.type === 'password';
    campo.type = mostrar ? 'text' : 'password';
    botao.querySelector('i').className = mostrar ? 'bi bi-eye-slash' : 'bi bi-eye';
    botao.setAttribute('aria-label', mostrar ? 'Ocultar senha' : 'Mostrar senha');
}));

const fotoCadastro = document.getElementById('foto');
const previewCadastro = document.getElementById('previewFotoCadastro');
if (fotoCadastro && previewCadastro) {
    const remover = document.getElementById('btnCancelarFoto');
    fotoCadastro.addEventListener('change', () => {
        const arquivo = fotoCadastro.files[0];
        const imagem = arquivo && arquivo.type.startsWith('image/');
        previewCadastro.src = imagem ? URL.createObjectURL(arquivo) : previewCadastro.dataset.padrao;
        remover.hidden = !arquivo;
    });
    // o createUsuario.js já limpa o input; aqui volta o avatar padrão
    remover.addEventListener('click', () => {
        previewCadastro.src = previewCadastro.dataset.padrao;
        remover.hidden = true;
    });
}
