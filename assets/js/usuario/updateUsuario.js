const baseUrl = 'ws/';
const btnEditar = document.getElementById('btnEditar');

const fotoInput = document.getElementById('foto');
const btnCancelarFoto = document.getElementById('btnCancelarFoto');

function validaUsername(username) {
    let erroUsername = document.getElementById("usernameError");
    if (username.trim() === "") {
        erroUsername.textContent = "É necessário escrever o Username.";
        return false;
    }
    if (username.trim().length < 3) {
        erroUsername.textContent = "Seu Username deve ter no mínimo 3 caracteres.";
        return false;
    }
    if (username.trim().length > 20) {
        erroUsername.textContent = "Seu Username deve ter no máximo 20 caracteres.";
        return false;
    }
    erroUsername.textContent = "";
    return true;
}

function validaBio(bio) {
    let erroBio = document.getElementById("bioError");
    if (bio.trim().length > 140) {
        erroBio.textContent = "Sua bio deve ter no máximo 140 caracteres.";
        return false;
    }
    erroBio.textContent = "";
    return true;
}

function validaFoto() {
    let fotoError = document.getElementById('fotoError');
    let files = Array.from(fotoInput.files);

    if (files.length === 0) {
        fotoError.textContent = '';
        return true; 
    }

    for (let file of files) {
        const erro = !/\.(jpe?g|png|webp|gif)$/i.test(file.name) ? `Arquivo inválido: ${file.name}. Use JPG, PNG, WEBP ou GIF.`
            : file.size > 10 * 1024 * 1024 ? 'A foto pode ter no máximo 10 MB.' : '';
        if (erro) {
            fotoError.textContent = erro;
            fotoInput.value = '';
            return false;
        }
    }
    fotoError.textContent = '';
    return true;
}

const previewFoto = document.getElementById('previewFoto');
const fotoOriginal = previewFoto.src;

fotoInput.addEventListener('change', () => {
    const file = fotoInput.files[0];
    const aceita = file && validaFoto(); // recusada: o campo foi limpo, então a prévia volta para a foto atual
    previewFoto.src = aceita ? URL.createObjectURL(file) : fotoOriginal;
    btnCancelarFoto.hidden = !aceita;
});

btnCancelarFoto.addEventListener('click', () => {
    fotoInput.value = '';
    previewFoto.src = fotoOriginal;
    btnCancelarFoto.hidden = true;
    document.getElementById('fotoError').textContent = '';
});

btnEditar.addEventListener('click', (e) => {
    e.preventDefault();

    const username = document.getElementById("username").value;
    const bio = document.getElementById("bio").value;
    const isUsernameValid = validaUsername(username);
    const isBioValid = validaBio(bio);
    const isFotoValid = validaFoto();

    if (isUsernameValid && isBioValid && isFotoValid) {
        atualizar();
    }
});

async function atualizar(){
    if (!await confirmar({ titulo: 'Salvar as alterações do perfil?', botao: 'Salvar', icone: 'bi-check2' })) return;

    let form = document.getElementById('formEditarPerfil');
    let formData = new FormData(form);

    fetch(`${baseUrl}usuario/wsUpdateUsuario.php`, {
        method: 'POST',
        body: formData
    }).then(response => {
        if(!response.ok){
            throw new Error('Não foi possível editar o perfil.');
        }
        return response.json();
    })
    .then(data => {
        if(data.sucess){
            sucesso('Perfil salvo!', () => location.assign('perfil.php'));
        } else{
            document.getElementById('erroCadastro').innerText = data.mensagem;
        }
    }).catch(() => falhou('Não foi possível salvar o perfil agora. Tente de novo.'));
}