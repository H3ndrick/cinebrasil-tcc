// Editar perfil → Conta e segurança: confirmação de e-mail, 2FA e exclusão de conta
const mensagemConta = document.getElementById('mensagemConta');

function mostrarMensagem(texto, ok) {
    mensagemConta.textContent = texto;
    mensagemConta.className = `alert ${ok ? 'alert-success' : 'alert-danger'}`;
}

async function acaoConta(dados) {
    const formData = new FormData();
    Object.entries(dados).forEach(([chave, valor]) => formData.append(chave, valor));
    // sem rede ou resposta estranha: a mesma forma de erro que o servidor devolve
    return fetch('ws/usuario/wsConta.php', { method: 'POST', body: formData }).then(r => r.json())
        .catch(() => ({ success: false, mensagem: 'Não foi possível concluir agora. Tente de novo.' }));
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
    recarregar();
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

// Notificações: cada interruptor salva na hora; com a chave geral desligada os outros ficam travados.
// Os envios entram numa fila: o estado do formulário é lido quando a vez chega, então o último clique sempre vence
const formNotificacoes = document.getElementById('formNotificacoes');
let filaNotificacoes = Promise.resolve();
formNotificacoes.addEventListener('change', () => {
    const ativas = formNotificacoes.elements.ativas.checked;
    formNotificacoes.querySelectorAll('input:not([name=ativas])').forEach(i => { i.disabled = !ativas; });
    filaNotificacoes = filaNotificacoes.then(async () => {
        const dados = new FormData();
        dados.append('acao', 'notificacoes');
        formNotificacoes.querySelectorAll('input').forEach(i => dados.append(i.name, i.checked ? '1' : '0'));
        try {
            const data = await (await fetch('ws/usuario/wsConta.php', { method: 'POST', body: dados })).json();
            data.success ? sucesso(data.mensagem) : falhou(data.mensagem);
        } catch {
            falhou('Não foi possível salvar agora. Tente de novo.');
        }
    });
});

// cada aba tem endereço próprio (editarPerfil.php#conta, #notificacoes, #privacidade); a de perfil é a padrão
const botaoAba = document.querySelector(`[data-bs-target="#aba${location.hash.slice(1, 2).toUpperCase()}${location.hash.slice(2).replace(/\W/g, '')}"]`);
if (botaoAba) bootstrap.Tab.getOrCreateInstance(botaoAba).show();
document.querySelectorAll('[data-bs-toggle="tab"]').forEach(b => b.addEventListener('shown.bs.tab', () => {
    const aba = b.dataset.bsTarget.slice(4).toLowerCase();
    history.replaceState(null, '', location.pathname + location.search + (aba === 'perfil' ? '' : `#${aba}`));
}));
