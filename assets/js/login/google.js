// Login/cadastro com Google: o navegador entrega um ID token e o servidor (ws/login/wsGoogle.php) o valida
(() => {
    const alvo = document.getElementById('googleEntrar');
    if (!alvo) return;

    const form = document.getElementById('googleCadastro');
    const formSenha = document.getElementById('googleVincular');
    const erro = document.getElementById('googleErro');
    const volta = alvo.dataset.volta || '';

    const enviar = dados => fetch('ws/login/wsGoogle.php', { method: 'POST', body: new URLSearchParams(dados) })
        .then(r => r.json());

    function tratar(d) {
        if (d.success && d.precisaCadastro) {
            // conta nova: falta escolher o @usuário e aceitar os termos
            document.querySelectorAll('#loginForm, #formCadastro, .auth-ou, #googleEntrar, .auth-title, .auth-foot').forEach(el => el.hidden = true);
            document.getElementById('googleEmail').textContent = d.email;
            document.getElementById('googleUsername').value = d.username;
            form.hidden = false;
            return;
        }
        if (d.success && d.precisaSenha) {
            // já existe conta com este e-mail e o Google não prova que é da mesma pessoa: pede a senha dela
            document.querySelectorAll('#loginForm, #formCadastro, .auth-ou, #googleEntrar, .auth-title, .auth-foot').forEach(el => el.hidden = true);
            document.getElementById('googleVincularEmail').textContent = d.email;
            formSenha.hidden = false;
            return;
        }
        if (d.success) {
            window.location.replace(d.doisFatores ? 'login2fa.php' : d.redirect);
            return;
        }
        if (d.recomecar) setTimeout(() => window.location.reload(), 3000); // dá tempo de ler a mensagem
        erro.textContent = d.mensagem || 'Não foi possível entrar com o Google.';
        erro.classList.toggle('aviso-bloqueio', !!d.bloqueada);
    }

    function iniciar() {
        google.accounts.id.initialize({
            client_id: alvo.dataset.clientId,
            nonce: alvo.dataset.nonce,
            callback: r => { erro.textContent = ''; enviar({ credential: r.credential, volta }).then(tratar).catch(() => { erro.textContent = 'Não foi possível entrar com o Google.'; }); },
        });
        google.accounts.id.renderButton(alvo, { theme: 'outline', size: 'large', shape: 'pill', text: 'continue_with', locale: 'pt-BR', width: Math.min(alvo.clientWidth, 400) });
    }

    // a biblioteca do Google carrega async: pode chegar antes ou depois deste script
    if (window.google && google.accounts) iniciar();
    else window.onGoogleLibraryLoad = iniciar;

    formSenha.addEventListener('submit', e => {
        e.preventDefault();
        erro.textContent = '';
        enviar({ acao: 'vincular', password: document.getElementById('googleSenha').value, volta })
            .then(tratar).catch(() => { erro.textContent = 'Não foi possível entrar com o Google.'; });
    });

    form.addEventListener('submit', e => {
        e.preventDefault();
        erro.textContent = '';
        enviar({
            acao: 'concluir',
            username: document.getElementById('googleUsername').value,
            termos: document.getElementById('googleTermos').checked ? '1' : '0',
            volta,
        }).then(tratar).catch(() => { erro.textContent = 'Não foi possível criar a conta.'; });
    });
})();
