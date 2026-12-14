// Editar perfil → Conta e segurança: confirmação de e-mail, 2FA e exclusão de conta
const mensagemConta = document.getElementById('mensagemConta');

function mostrarMensagem(texto, ok) {
    mensagemConta.textContent = texto;
    mensagemConta.className = `alert ${ok ? 'alert-success' : 'alert-danger'}`;
}

async function acaoConta(dados) {
    const formData = new FormData();
    Object.entries(dados).forEach(([chave, valor]) => formData.append(chave, valor));
    const resposta = await fetch('ws/usuario/wsConta.php', { method: 'POST', body: formData });
    return resposta.json();
}

document.getElementById('btnReenviarConfirmacao')?.addEventListener('click', async () => {
    const data = await acaoConta({ acao: 'reenviarConfirmacao' });
    mostrarMensagem(data.mensagem, data.success);
});

// 2FA pede a senha atual antes de mudar
const btnTwofa = document.getElementById('btnTwofa');
const modalSenha = new bootstrap.Modal(document.getElementById('modalSenha'));

btnTwofa.addEventListener('click', () => {
    document.getElementById('senhaConfirmacao').value = '';
    document.getElementById('senhaErro').textContent = '';
    modalSenha.show();
});

document.getElementById('formSenha').addEventListener('submit', async (e) => {
    e.preventDefault();
    const data = await acaoConta({ acao: 'twofa', ativar: btnTwofa.dataset.ativar, senha: document.getElementById('senhaConfirmacao').value });
    if (!data.success) {
        document.getElementById('senhaErro').textContent = data.mensagem;
        return;
    }
    modalSenha.hide();
    window.location.reload();
});

document.getElementById('formExcluirConta')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const data = await acaoConta({ acao: 'excluir', senha: document.getElementById('senhaExcluir').value });
    if (!data.success) {
        document.getElementById('excluirErro').textContent = data.mensagem;
        return;
    }
    window.location.href = 'index.php';
});
