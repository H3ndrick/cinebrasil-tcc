// Esqueleto de cada página: o contorno do que vai aparecer, com as mesmas classes de layout da página real
// (container, poster-grid, filme-pagina...), para o conteúdo entrar no lugar sem pular. Quem mostra é o transicao.js.
(() => {
    const b = (classe = '', estilo = '') => `<i class="esq-bloco ${classe}"${estilo ? ` style="${estilo}"` : ''}></i>`;
    const linha = (largura, altura = '.8rem') => b('esq-linha', `width:${largura};height:${altura}`);
    const vezes = (n, html) => html.repeat(n);

    const titulo = linha('min(60%, 14rem)', '2rem');
    const poster = b('esq-poster');
    const cartao = `<div class="esq-card">${b('esq-foto')}<span>${linha('35%')}${linha('100%')}${linha('70%')}</span></div>`;
    const fileira = `<div class="esq-fileira">${linha('9rem', '1.2rem')}<div>${vezes(8, poster)}</div></div>`;
    const abas = `<div class="esq-abas">${vezes(4, linha('5.5rem', '1rem'))}</div>`;
    const cabeca = `<div class="page-head">${titulo}${b('esq-pilula')}</div>`;
    const pagina = (html, estreita = '') => `<div class="container page ${estreita}">${html}</div>`;
    const banner = b('filme-backdrop esq-banner');

    // filme e comunidade têm a mesma grade: imagem, meio e lateral
    const ficha = `${banner}<div class="container filme-pagina">
        <div class="filme-poster">${poster}</div>
        <div class="filme-meio"><div class="filme-titulo">${linha('60%', '2.4rem')}${linha('40%')}</div>${vezes(3, linha('100%'))}${linha('70%')}<br>${vezes(2, cartao)}</div>
        <div class="filme-lateral">${b('esq-painel')}${b('esq-painel')}</div></div>`;
    const feed = `<div class="container feed-pagina"><div class="esq-feed"><div>${vezes(5, cartao)}</div><div>${b('esq-painel')}${b('esq-painel')}</div></div></div>`;
    const tabela = pagina(titulo + vezes(8, `<div class="esq-card esq-membro">${b('esq-foto')}<span>${linha('30%')}${linha('45%')}</span></div>`));
    const formulario = pagina(titulo + `<div class="esq-form">${vezes(4, linha('7rem') + b('esq-campo'))}${b('esq-pilula')}</div>`, 'page-narrow');
    const conversa = pagina(titulo + vezes(4, cartao), 'page-narrow');

    const FORMAS = {
        index: feed,
        filmes: pagina(titulo + vezes(3, fileira)),
        busca: pagina(titulo + abas + `<div class="poster-grid">${vezes(12, poster)}</div>`),
        filme: ficha,
        comunidade: ficha,
        lista: `${banner}<div class="container lista-pagina"><div class="lista-hero">${linha('60%', '2.4rem')}${linha('40%')}${b('esq-pilula')}</div><div class="poster-grid">${vezes(10, poster)}</div></div>`,
        listas: pagina(cabeca + `<div class="listas-grid">${vezes(8, b('esq-lista'))}</div>`),
        comunidades: pagina(cabeca + `<div class="comu-grid">${vezes(5, b('esq-comunidade'))}</div>`),
        perfil: `${banner}<div class="container hero-info">${b('hero-avatar esq-avatar')}<div class="esq-perfil">${linha('12rem', '2rem')}${linha('16rem')}</div></div><div class="container">${abas}${vezes(3, cartao)}</div>`,
        pessoa: pagina(`<div class="esq-card esq-pessoa">${b('esq-avatar')}<span>${linha('12rem', '2rem')}${linha('90%')}${linha('70%')}</span></div><div class="poster-grid">${vezes(6, poster)}</div>`),
        mensagens: pagina(`<div class="esq-chat"><div>${vezes(6, `<div class="esq-card esq-membro">${b('esq-foto')}<span>${linha('50%')}${linha('80%')}</span></div>`)}</div>${b('esq-painel')}</div>`),
        post: conversa, postFeed: conversa, notificacoes: conversa,
        usuarios: tabela, denuncias: tabela, comentariosRetidos: tabela, sugestoes: tabela, gerenciarComunidade: tabela,
    };
    ['login', 'login2fa', 'cadastro', 'criarLista', 'editarLista', 'cadastroComunidades', 'comunidadeEdit', 'publicarComunidade', 'editarPerfil', 'esqueciSenha', 'redefinirSenha']
        .forEach(p => { FORMAS[p] = formulario; });

    // /filme/598, filme.php?id=598 e /filmes levam ao nome da página
    window.paginaDe = url => url.pathname.slice(new URL(document.baseURI).pathname.length).split('/')[0].replace(/\.php$/, '') || 'index';
    window.esqueletoDe = url => FORMAS[paginaDe(url)] ?? conversa;
    // blocos soltos, para trechos que carregam dentro da página
    window.esqueletoCartoes = n => vezes(n, cartao);
})();
// navegador sem transição entre páginas (Firefox, iPhone antigo): o CSS faz uma entrada simples. Aqui porque roda antes de a página aparecer
if (!('onpagereveal' in window)) document.documentElement.classList.add('sem-transicao');
// vidro desenhado (vidro.js): marcado já aqui para o CSS não baixar as imagens grandes da versão reserva
if (window.WebGL2RenderingContext && !matchMedia('(prefers-reduced-transparency: reduce)').matches) document.documentElement.classList.add('vidro-gl');
// sentido da troca de página no celular: voltar no histórico ou ir para uma aba à esquerda da barra entra pela esquerda
let jaApareceu = false;
addEventListener('pagereveal', e => {
    const guardada = jaApareceu; // a mesma página aparecendo de novo: veio do cache de voltar
    jaApareceu = true;
    // Safari sem a API navigation: a página anterior vem do referrer, e voltar/avançar conta como voltar
    const tipo = guardada ? 'traverse' : { back_forward: 'traverse', navigate: 'push' }[performance.getEntriesByType('navigation')[0]?.type] ?? 'reload';
    const { from, entry, navigationType } = window.navigation?.activation ?? { from: { url: document.referrer, index: 1 }, entry: { url: location.href, index: 0 }, navigationType: tipo };
    if (!e.viewTransition?.types || !from?.url || navigationType === 'reload' || navigationType === 'replace') return;
    const abas = ['index', 'filmes', 'comunidades', 'listas', 'perfil'];
    const [de, para] = [from, entry].map(x => abas.indexOf(paginaDe(new URL(x.url))));
    const volta = navigationType === 'traverse' ? entry.index < from.index : de >= 0 && para >= 0 && para < de;
    e.viewTransition.types.add(volta ? 'volta' : 'avanca');
});
