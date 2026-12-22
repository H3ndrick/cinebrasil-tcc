// Suspender (3 dias), banir ou reativar usuários na página de usuários (só admin do site)
const TEXTOS_MODERACAO = {
    suspender: { titulo: n => `Suspender ${n} por 3 dias?`, texto: 'A pessoa sai na hora e só consegue entrar de novo depois de 3 dias. Avaliações, posts e listas continuam no site.', botao: 'Suspender', icone: 'bi-clock-history', tipo: 'aviso' },
    banir:     { titulo: n => `Banir ${n}?`, texto: 'A pessoa perde o acesso à conta de vez. Avaliações, posts e listas continuam no site.', botao: 'Banir', icone: 'bi-slash-circle', tipo: 'perigo' },
    reativar:  { titulo: n => `Reativar ${n}?`, texto: 'A conta volta a funcionar normalmente.', botao: 'Reativar', icone: 'bi-arrow-counterclockwise', tipo: 'sucesso' },
};

document.addEventListener('click', async (e) => {
    const link = e.target.closest('[data-moderar]');
    if (!link) return;
    e.preventDefault();
    const { moderar: acao, id } = link.dataset;
    const nome = document.querySelector(`#tr-usuario-${id} .membro-nome`)?.textContent ?? 'este usuário';
    const t = TEXTOS_MODERACAO[acao];
    if (!await confirmar({ ...t, titulo: t.titulo(nome) })) return;

    const dados = new FormData();
    dados.append('idUsuario', id);
    dados.append('acao', acao);
    try {
        const resposta = await (await fetch('ws/usuario/wsModerarUsuario.php', { method: 'POST', body: dados })).json();
        if (!resposta.sucess) throw new Error(resposta.mensagem);
        await atualizarPartes(`#tr-usuario-${id}`); // etiquetas e ações da linha mudam juntas
        sucesso({ suspender: 'Conta suspensa por 3 dias', banir: 'Conta banida', reativar: 'Conta reativada' }[acao]);
    } catch (erro) {
        falhou(erro.message || 'Não foi possível atualizar a conta agora.');
    }
});
