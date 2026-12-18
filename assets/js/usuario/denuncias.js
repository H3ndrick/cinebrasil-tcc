// Área de denúncias (admin): abas Usuários/Comentários/Avaliações; OK, excluir o conteúdo, suspender 3 dias ou banir
const janelaDenuncias = document.getElementById('janelaDenuncias');
const abasDenuncias = document.getElementById('abasDenuncias');
abasDeslizantes(abasDenuncias, janelaDenuncias).pular(+janelaDenuncias.dataset.aba || 0);
// Recentes/Por usuário mantêm a aba aberta
document.querySelectorAll('[data-ver]').forEach(a => a.addEventListener('click', () => {
    const aba = ['usuario', 'post', 'analise'][[...abasDenuncias.querySelectorAll('.categoria-perfil')].findIndex(t => t.classList.contains('ativa'))];
    a.href = `denuncias.php?aba=${aba}${a.dataset.ver ? '&ver=' + a.dataset.ver : ''}`;
}));

const CONTEUDO = { post: 'o comentário', analise: 'a avaliação', feed: 'o post' };
const TEXTOS_DENUNCIA = {
    descartar: { titulo: n => `Liberar a denúncia contra ${n}?`, texto: t => t === 'usuario' ? 'Nada acontece com a conta e a denúncia é fechada.' : `Nada acontece: ${CONTEUDO[t]} continua no site e as denúncias sobre ele são fechadas.`, botao: 'OK, liberar', icone: 'bi-check-lg', tipo: 'sucesso' },
    excluir:   { titulo: n => `Excluir o conteúdo de ${n}?`, texto: t => `${CONTEUDO[t][0].toUpperCase() + CONTEUDO[t].slice(1)} é apagado e as denúncias sobre ele são fechadas. Não dá para desfazer.`, botao: 'Excluir', icone: 'bi-trash3', tipo: 'perigo' },
    suspender: { titulo: n => `Suspender ${n} por 3 dias?`, texto: t => 'A pessoa sai na hora e fica 3 dias sem acesso. Todas as denúncias abertas contra ela são fechadas.' + (t === 'usuario' ? '' : ` Tudo dela denunciado nesta aba é apagado.`), botao: 'Suspender', icone: 'bi-clock-history', tipo: 'aviso' },
    banir:     { titulo: n => `Banir ${n}?`, texto: t => 'A pessoa perde o acesso de vez. Todas as denúncias abertas contra ela são fechadas.' + (t === 'usuario' ? '' : ` Tudo dela denunciado nesta aba é apagado.`), botao: 'Banir', icone: 'bi-slash-circle', tipo: 'perigo' },
};

document.addEventListener('click', async (e) => {
    const link = e.target.closest('[data-resolver]');
    if (!link) return;
    e.preventDefault();
    const { resolver: acao, id, nome, tipo } = link.dataset;
    const t = TEXTOS_DENUNCIA[acao];
    if (!await confirmar({ ...t, titulo: t.titulo(nome), texto: t.texto(tipo) })) return;

    const dados = new FormData();
    dados.append('idDenuncia', id);
    dados.append('acao', acao);
    try {
        const r = await (await fetch('ws/usuario/wsResolverDenuncia.php', { method: 'POST', body: dados })).json();
        if (!r.sucess) throw new Error(r.mensagem);
        // recarrega na mesma aba: suspender/banir fecha várias denúncias de uma vez
        const url = new URL(location.href);
        url.searchParams.set('aba', tipo === 'feed' ? 'post' : tipo);
        location.href = url;
    } catch (erro) {
        falhou(erro.message || 'Não foi possível resolver agora.');
    }
});
