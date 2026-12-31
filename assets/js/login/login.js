const baseUrl = 'ws/';

// aceita e-mail ou @usuário: o servidor decide qual é
function validaEmail(login) {
    let erroEmail = document.getElementById("emailError");

    if (login.trim() === "") {
        erroEmail.textContent = "Digite seu e-mail ou @usuário.";
        return false;
    }

    erroEmail.textContent = "";
    return true;
}

function validaSenha(senha) {
    let erroSenha = document.getElementById('passwordError');
    if (senha.trim() === '') {
        erroSenha.textContent = 'Senha não pode estar vazia.';
        return false;
    }

    erroSenha.textContent = '';
    return true;
}

document.getElementById('btnLogin').addEventListener('click', (e) => {
    e.preventDefault();
    
    const email = document.getElementById("email").value;
    const senha = document.getElementById("password").value;
   
    document.getElementById('mensagemErro').textContent = '';
 
    if (validaEmail(email) && validaSenha(senha)) {
        login();
    }
});

function login() {
    let form = document.getElementById('loginForm');
    let formData = new FormData(form);

    fetch(`${baseUrl}login/wsLogin.php`, {
        method: 'POST',
        body: formData
    }).then(response => {
        if (!response.ok) {
            throw new Error('Erro ao tentar logar');
        }
        return response.json(); // Trata a resposta como JSON
    })
    .then(data => {

        if (data.success) {
            window.location.replace(data.doisFatores ? 'login2fa.php' : data.redirect);
        } else {
            // Exibe a mensagem de erro caso o login não tenha sido bem-sucedido; conta banida/suspensa vira um aviso destacado
            const erro = document.getElementById('mensagemErro');
            erro.textContent = data.mensagem;
            erro.classList.toggle('aviso-bloqueio', !!data.bloqueada);
        }
    }).catch(error => {
    });
}