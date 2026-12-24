// Esqueleto de cada página: o contorno do que vai aparecer, com as mesmas tags e classes de layout da página real.
// O texto vira uma barra dentro do elemento real (<h1>, <p>...), então a altura de cada linha é a da própria página
// e o conteúdo entra no lugar, sem pular. Quem mostra é o transicao.js.
(() => {
    const t = largura => `<esq-t style="width:${largura}"></esq-t>`;
    const ts = (...larguras) => larguras.map(t).join('<br>');
    const b = (classe = '', estilo = '') => `<esq-b class="${classe}" style="${estilo}"></esq-b>`;
    const botao = (largura, classe = 'btn-pilula') => `<esq-b class="btn ${classe}" style="width:${largura}">&nbsp;</esq-b>`;
    const campo = (altura = '') => `<div class="form-control" style="height:${altura}">&nbsp;</div>`;
    const pilula = (largura, altura = '2rem') => b('esq-pilula', `width:${largura};height:${altura}`);
    const vezes = (n, html) => Array.from({ length: n }, (_, i) => typeof html === 'function' ? html(i) : html).join('');
    // larguras variadas, sempre as mesmas: sorteio faria o contorno mudar a cada visita
    const varia = (i, ...opcoes) => opcoes[i % opcoes.length];

    // ---------- peças ----------
    const poster = b('poster-container');
    const cabeca = (largura, extra = '') => `<div class="page-head"><h1 class="page-title">${t(largura)}</h1>${extra}</div>`;
    const ordem = '<div class="analises-abas">' + b('invisible', 'width:13rem;height:1.95rem') + '</div>';
    const rotulo = largura => `<h2 class="secao-rotulo">${t(largura)}</h2>`;
    const chip = `<span class="comu-chip">${b('', 'width:34px;height:34px')}<span><small>${t('4rem')}</small>${t('7.9rem')}</span>${b('', 'width:14px;height:14px')}</span>`;
    const postFeed = i => `<article class="feed-item"><a>${b('feed-avatar')}</a><div class="feed-corpo">
        <header><span class="feed-nome">${t(varia(i, '6rem', '7.5rem', '5.5rem'))}</span><time>${t('2.5rem')}</time></header>
        <p class="feed-texto">${varia(i, ts('70%'), ts('100%', '92%', '45%'), ts('100%', '60%'))}</p>
        <footer class="feed-rodape">${pilula('6.3rem', '2.05rem')}${t('5rem')}</footer></div></article>`;
    const lista = i => `<div class="lista-card"><div class="lista-pilha">${vezes(4, n => b('lista-poster', `--i:${n}`))}</div>
        <div class="lista-info"><h2 class="lista-nome">${t(varia(i, '65%', '50%', '75%'))}</h2><p class="lista-desc">${t(varia(i, '80%', '90%', '60%'))}</p>
        <div class="lista-meta"><span class="lista-meta-autor">${b('esq-foto', 'width:22px;height:22px')}${t('5rem')}</span>${pilula('5.9rem', '1.75rem')}</div></div></div>`;
    const comunidade = i => `<div class="esq-comu"><div class="comu-body">${b('comu-avatar')}<div class="comu-text">
        <h2>${t(varia(i, '11rem', '9rem', '12.5rem'))}</h2><p>${varia(i, t('14rem'), ts('20rem', '7rem'), ts('19rem', '10rem'))}</p>${pilula('12.5rem', '2.05rem')}</div></div></div>`;
    const pessoaLinha = i => `<article class="usuario-card"><div class="usuario-card-banner"></div><span class="usuario-card-perfil">${b('esq-foto', 'width:68px;height:68px')}<strong>${t(varia(i, '6rem', '5rem', '7rem'))}</strong></span>
        <p>${ts('9rem', varia(i, '5rem', '3.5rem'))}</p></article>`;
    const analise = i => `<article class="analise-item">${b('analise-avatar')}<div class="analise-corpo"><header>${t(varia(i, '6rem', '7.5rem'))}</header>${t('5.6rem')}
        <p>${varia(i, ts('100%', '55%'), ts('80%'))}</p><footer>${pilula('5.8rem', '1.75rem')}</footer></div></article>`;
    const conversa = i => `<div class="chat-item">${b('chat-avatar')}<span class="chat-item-texto"><strong>${t(varia(i, '6rem', '8rem', '5rem'))}</strong><small>${t(varia(i, '70%', '90%', '55%'))}</small></span></div>`;
    const membro = (i, email = true) => `<div class="membro">${b('membro-foto')}<div class="membro-info"><span class="membro-linha">${t(varia(i, '7rem', '9rem', '6rem'))}${pilula('4.6rem', '1.25rem')}</span>${email ? `<small>${t(varia(i, '10rem', '12rem', '9rem'))}</small>` : ''}</div>
        ${email || i ? `<div class="membro-acoes">${pilula('8.2rem')}${pilula('8.5rem')}</div>` : ''}</div>`; // na comunidade o primeiro é o dono, sem botões
    const notificacao = i => `<div class="notif">${b('esq-foto', 'width:48px;height:48px')}<span class="notif-corpo"><span class="notif-texto">${t(varia(i, '16rem', '13rem', '14.5rem'))}</span><small class="notif-tempo">${t('4rem')}</small></span></div>`;
    const post = i => `<article class="post-card"><header class="post-autor">${b('analise-avatar')}${t('5.5rem')}${t('7rem')}</header>
        <h3 class="post-titulo">${t(varia(i, '45%', '60%'))}</h3><p>${ts('100%', varia(i, '80%', '50%'))}</p><footer class="post-rodape">${pilula('6.3rem', '2.05rem')}</footer></article>`;
    const fileira = i => `<section class="fileira"><h2 class="fileira-titulo">${t(varia(i, '5.5rem', '4.5rem', '10rem'))}</h2><div class="carrossel"><div class="carrossel-trilho">${vezes(8, poster)}</div></div></section>`;
    const escolha = i => `<div class="form-check">${b('form-check-input')}<span class="form-check-label">${t(varia(i, '9rem', '12rem', '7rem'))}</span></div>`;
    const achado = i => `<li>${b('tmdb-sem-capa')}<span><strong>${t(varia(i, '9rem', '7rem'))}</strong><small>${t('4rem')}</small></span></li>`;

    // ---------- moldes de página ----------
    const seta = '<div class="container voltar-linha"><span class="voltar-link"><i class="bi bi-arrow-left"></i></span></div>';
    const pagina = (html, classe = '') => `${seta}<main class="container page ${classe}">${html}</main>`;
    const secao = html => `<main class="container page">${html}</main>`; // páginas do menu: sem "Voltar"
    const sobre = html => html.replace('voltar-linha', 'voltar-linha esq-sobre'); // a nav fica por cima da imagem do topo
    const item = (rotulo, dentro = campo()) => `<div class="mb-3"><label class="form-label">${t(rotulo)}</label>${dentro}</div>`;
    const texto = '5.4rem';
    const chave = `<div class="form-check form-switch mb-3">${b('form-check-input')}<span class="form-check-label">${t('7rem')}</span><div class="form-text">${t('10rem')}</div></div>`;
    const acoes = `<div class="criar-acoes">${pilula('5.8rem', '3rem')}${pilula('9rem', '3rem')}</div>`;

    // filme e comunidade têm a mesma grade: imagem, título, texto e lateral
    const ficha = (classe, capa, meta, meio, lateral, depois) => `${sobre(seta)}<main><div class="filme-backdrop"></div><div class="container filme-pagina ${classe}">
        <aside class="filme-poster ${classe && 'comu-capa'}">${b(capa)}</aside>${depois}
        <div class="filme-meio"><header class="filme-titulo"><h1>${t('min(80%, 16rem)')}</h1><p class="filme-meta">${t('13rem')}${classe ? '' : `<span class="esq-so-cel"><br>${t('5rem')}</span>`}</p>${meta}</header>${meio}</div>
        <aside class="filme-lateral">${lateral}</aside></div></main>`;
    const topoAnalises = `<div class="analises-topo">${rotulo('6rem')}${ordem}</div>`;
    const filme = ficha('', 'esq-poster', `<ul class="filme-generos"><li>${pilula('3.7rem', '1.7rem')}</li><li>${pilula('3.5rem', '1.7rem')}</li></ul>`,
        `<div class="filme-sinopse"><p>${ts('100%', '96%', '55%')}</p></div><section class="filme-creditos">${rotulo('4rem')}<div class="carrossel"><ul class="elenco"><li>${b('esq-foto', 'width:56px;height:56px;margin:auto')}<br>${t('4rem')}</li></ul></div></section>`,
        `<div class="painel painel-avaliacao"><div class="painel-titulo">${t('3rem')}</div><div class="star-rating estrelas-grandes esq-estrelas">${vezes(5, '<span class="est"><i class="bi bi-star-fill"></i></span>')}</div><p class="painel-dica">&nbsp;</p></div>
         <div class="acoes-filme">${vezes(3, `<span class="acao-filme"><i class="bi bi-heart esq-icone"></i><span>${t('3rem')}</span></span>`)}</div>`,
        '');
    const fichaComunidade = ficha('comu-pagina', 'esq-capa', '', `<div class="filme-sinopse"><p>${ts('100%', '65%')}</p></div><section class="filme-analises">${topoAnalises}<div class="post-feed">${vezes(3, post)}</div></section>`,
        `<div class="comu-acoes">${botao('100%', 'comu-publicar')}</div>`,
        `<div class="painel comu-sobre filme-onde"><div class="painel-titulo">${t('2.5rem')}</div><div class="comu-stats">${vezes(2, `<div><strong>${t('1.2rem')}</strong><span>${t('4rem')}</span></div>`)}</div>
         <ul class="comu-info"><li>${t('11rem')}</li><li>${t('9rem')}</li></ul></div>`);

    const inicio = `<main class="container page feed-pagina"><div class="feed-grade"><div class="feed-principal"><div class="hero-legenda feed-destaque"><a class="ativo"><small>${t('4.5rem')}</small><strong>${t('min(70vw, 15rem)')}</strong></a></div>
        <div class="feed-novo">${b('feed-avatar')}<div class="feed-novo-corpo"><div class="feed-escrever esq-escrever">${t('60%')}</div><div class="feed-novo-rodape">${b('esq-pilula esq-acao')}${b('esq-pilula esq-acao')}<span class="feed-contador"></span>${botao('5.3rem', 'btn-sm')}</div></div></div>
        <div class="feed-lista">${vezes(4, postFeed)}</div></div>
        <aside class="feed-lateral"><section class="feed-bloco"><h2>${t('9rem')}</h2>${b('ranking-abas', 'height:2.2rem')}<ol class="feed-ranking">${vezes(5, i => `<li><a><span class="feed-ranking-pos">&nbsp;</span>${b('', 'width:34px;height:51px;border-radius:6px')}<span><strong>${t(varia(i, '8rem', '6.5rem', '9.5rem'))}</strong><small>${t('6rem')}</small></span></a></li>`)}</ol></section>
        <section class="feed-bloco"><h2>${t('5rem')}</h2><ul class="feed-pessoas">${vezes(4, i => `<li><a>${b('esq-foto', 'width:36px;height:36px')}<span><strong>${t(varia(i, '5rem', '6rem'))}</strong><small>${t('4rem')}</small></span></a></li>`)}</ul></section></aside></div></main>`;
    const inicioVisitante = `<main><section class="home-hero"><div class="container hero-conteudo"><h1>${t('min(80%, 24rem)')}</h1><p>${t('30rem')}<span class="esq-so-cel"><br>${t('50%')}</span></p><div class="d-flex flex-wrap gap-2">${botao('8.3rem', 'btn-lg')}${botao('5.5rem', 'btn-lg')}</div></div></section>
        <section class="container page-section"><div class="row g-4">${vezes(3, `<div class="col-12 col-md-6 col-lg-4"><div class="feature-card">${b('feature-icon')}<h2 class="h5">${t('9rem')}</h2><p class="w-100">${ts('100%', '92%', '60%')}</p></div></div>`)}</div></section></main>`;

    const acesso = html => `${seta}<main class="container auth-page"><div class="auth-card">${html}</div></main>`;
    const aviso = html => acesso(`<div class="text-center">${html}${botao('100%', '')}</div>`);
    const senha = acesso(`<h1 class="auth-title">${t('11rem')}</h1><p class="auth-sub">${t('85%')}</p>${item('3rem')}${botao('100%', '')}<p class="auth-foot">${t('7.4rem')}</p>`);
    const campoAcesso = rotulo => item(rotulo, `<div class="campo-icone">${campo()}</div>`);
    const entrar = (titulo, html) => `<main class="container auth-page auth-split"><aside class="auth-visual"></aside><div class="auth-card"><h1 class="auth-title">${t(titulo)}</h1><form>${html}</form></div></main>`;
    const login = entrar('4.5rem', campoAcesso('9rem') + campoAcesso('3rem').replace(/<label.*?<\/label>/, `<div class="d-flex justify-content-between align-items-baseline">$&${t('8rem')}</div>`) + botao('100%', 'btn-auth mt-2') + `<div class="auth-ou"><span>&nbsp;</span></div>${b('esq-pilula', 'height:40px')}<p class="auth-foot mt-3">${t('11rem')}</p>`);
    const cadastro = entrar('7rem', `<div class="auth-foto-linha">${b('auth-foto rounded-circle', 'width:72px;height:72px')}<div>${ts('6.5rem', '9rem')}</div></div>` + campoAcesso('8rem') + campoAcesso('3rem')
        + `<div class="row g-3 mb-1">${vezes(2, `<div class="col-sm-6"><label class="form-label">${t('5rem')}</label><div class="campo-icone">${campo()}</div></div>`)}</div><p class="form-text mb-3">${t('90%')}<span class="esq-so-cel"><br>${t('40%')}</span></p>
        <div class="mb-3"><span class="form-label">${t('8rem')}</span><div class="gostos esq-gostos">${vezes(8, i => pilula(varia(i, '3.5rem', '5rem', '6rem', '4.4rem')))}</div></div><div class="form-check mb-3">${b('form-check-input')}${ts('100%', '70%')}</div>` + botao('100%', 'btn-auth'));

    const formularioLista = extra => pagina(cabeca('10rem') + `<div class="criar-unico"><div class="painel criar-form">${item('2.6rem')}${item('4.4rem', campo(texto))}${chave}${extra}${acoes}</div></div>`, 'page-centro');
    const formularioComunidade = (extra, antes = '', depois = `<div class="mt-3">${chave}</div>`) => pagina(cabeca('min(18rem, 64vw)', extra) + `<div class="criar-layout"><div class="painel criar-form">${item('2.8rem')}<div class="mb-4"><label class="form-label">${t('4.4rem')}</label>${campo(texto)}</div>${antes}
        <div class="upload-grid">${vezes(2, `<div><span class="form-label">${t('2.6rem')}</span>${b('', 'height:140px')}</div>`)}</div>${depois}${acoes}</div>
        <aside class="criar-preview"><span class="painel-rotulo">${t('6rem')}</span>${comunidade(0)}</aside></div>`);
    // administração: painel com abas e cartões
    // sem pendência no menu, a página abre com o aviso de lista vazia
    const pendente = nome => !!document.querySelector(`.menu-admin-item[href="${nome}.php"] .menu-admin-qnt`);
    const central = (nome, abas, titulo, cartoes, filtro = '') => pagina(cabeca(titulo) + `<section class="painel retidos-central"><nav class="tabs-perfil retidos-abas">${abas.map(l => `<a class="categoria-perfil">${t(l)}</a>`).join('')}</nav>${filtro}${pendente(nome) ? cartoes : `<p class="empty-note">${t('min(100%, 19rem)')}</p>`}</section>`);
    const filtros = (...larguras) => `<div class="membros-filtro">${larguras.map(l => pilula(l)).join('')}</div>`;
    const denuncia = `<article class="denuncia-card"><div class="denuncia-topo"><a class="denuncia-alvo">${b('esq-foto', 'width:40px;height:40px')}<span><strong>${t('6rem')}</strong><small>${t('4.5rem')}</small></span></a></div>
        <div class="denuncia-item"><p class="denuncia-motivo-tag esq-tag">${t('9.5rem')}</p> <small>${t('10rem')}</small><blockquote class="denuncia-detalhes">${t('60%')}<span class="esq-so-cel"><br>${t('45%')}</span></blockquote></div><div class="membro-acoes denuncia-acoes">${pilula('3.7rem')}${pilula('8.5rem')}</div></article>`;
    const membros = (n, filtro, email) => `<section class="painel membros-painel">${filtro}<div class="membros">${vezes(n, i => membro(i, email))}</div></section>`;

    const perfil = url => {
        const meu = !url.searchParams.get('id') && !/\/perfil\/\d/.test(url.pathname);
        return `${meu ? '' : sobre(seta)}<main><section class="banner-perfil"></section><section class="container hero-info">${b('hero-avatar rounded-circle')}<div class="hero-text"><h1 class="hero-title">${t('11rem')}</h1><p class="hero-sub">${t('min(100%, 16rem)')}</p><div class="perfil-follow-info">${t('5.2rem')}${t('4.6rem')}</div></div>
            <div class="hero-actions">${meu ? '' : botao('8.4rem') + botao('6.5rem')}<div class="dropdown">${botao('', 'btn-pilula btn-mais')}</div></div></section>
            <nav class="container tabs-perfil">${['4.3em', '4.5em', '5.9em', '2.6em'].map(l => `<a class="categoria-perfil">${t(l)}</a>`).join('')}</nav>
            <div class="container"><section class="page-section">${meu ? ordem.replace('analises-abas', 'analises-abas mb-3') : ''}<div class="feed-lista feed-perfil">${vezes(3, postFeed)}</div></section></div></main>`;
    };
    const RESULTADOS = {
        filmes: `<div class="poster-grid poster-mosaico">${vezes(10, poster)}</div>`,
        usuarios: `<div class="usuarios-grid">${vezes(10, pessoaLinha)}</div>`,
        listas: `<div class="listas-grid">${vezes(6, lista)}</div>`,
        comunidades: `<div class="comu-grid">${vezes(4, comunidade)}</div>`,
        pessoas: `<div class="pessoas-grid">${vezes(6, i => `<div class="pessoa-card">${b('pessoa-sem-foto')}<strong>${t(varia(i, '6.5rem', '7.5rem'))}</strong><small>${t('3.6rem')}</small></div>`)}</div>`,
    };
    const busca = url => pagina(cabeca('min(18rem, 70vw)') + `<div class="search-form busca-campo d-lg-none">${b('esq-pilula', 'height:49px;flex:1')}</div><nav class="busca-abas">${['5.9rem', '9.4rem', '8.1rem', '11rem', '8.8rem'].map(l => pilula(l, '2.45rem')).join('')}</nav>`
        + (url.searchParams.get('q')?.trim() ? RESULTADOS[url.searchParams.get('tipo')] ?? RESULTADOS.filmes : `<p class="empty-note">${t('min(100%, 24rem)')}</p>`));

    const criarComunidade = `<div class="comu-card comu-criar"><div class="comu-body">${b('comu-avatar comu-criar-icone')}<div class="comu-text"><h2>${t('9rem')}</h2></div></div></div>`;
    const criarLista = `<div class="lista-card lista-criar"><div class="lista-pilha">${b('lista-poster lista-criar-icone', '--i:0')}${vezes(3, n => b('lista-poster vazio', `--i:${n + 1}`))}</div><div class="lista-info"><h2 class="lista-nome">${t('5rem')}</h2><p class="lista-desc">${t('90%')}<span class="esq-so-cel"><br>${t('5rem')}</span></p></div></div>`;
    // visitante não tem "criar lista"; vindo do login, a próxima página já é a de quem entrou
    const logado = () => !!document.getElementById('notifBotao') || /^login/.test(paginaDe(location));

    const FORMAS = {
        index: () => logado() ? inicio : inicioVisitante,
        filmes: () => `<main class="container page filmes-pagina"><h1 class="page-title">${t('6.5rem')}</h1>${vezes(3, fileira)}</main>`,
        busca,
        filme: () => filme,
        comunidade: () => fichaComunidade,
        lista: () => `${sobre(seta)}<main><div class="filme-backdrop lista-backdrop"></div><div class="container lista-pagina"><section class="lista-hero"><h1 class="lista-titulo">${t('min(90%, 20rem)')}</h1><p class="lista-hero-meta">${b('esq-foto', 'width:28px;height:28px')}${t('5.6rem')}${t('4rem')}</p><p class="lista-descricao">${t('min(100%, 18rem)')}</p><div class="lista-acoes">${botao('8.3rem')}</div></section>
            <section class="page-section"><div class="poster-grid">${vezes(10, poster)}</div></section></div></main>`,
        listas: () => secao(cabeca('5.5rem', ordem) + `<div class="listas-grid">${logado() ? criarLista : ''}${vezes(6, lista)}</div>`),
        comunidades: () => secao(cabeca('min(13rem, 55vw)', ordem) + `<div class="comu-grid">${criarComunidade}${vezes(6, comunidade)}</div>`),
        perfil,
        pessoa: () => pagina(`<header class="pessoa-topo">${b('esq-pessoa')}<div class="pessoa-info"><span class="pessoa-funcao">${t('2.2rem')}</span><div class="titulo-linha"><h1>${t('15rem')}</h1>${pilula('7rem', '2.4rem')}</div><ul class="pessoa-fatos">${pilula('14rem')}${pilula('15rem')}${pilula('9rem')}</ul><p class="pessoa-bio">${ts('100%', '97%', '100%', '60%')}</p><span class="pessoa-bio-mais">${t('4.5rem')}</span></div></header>
            <div class="analises-topo">${ordem}</div><div class="poster-grid mt-3">${vezes(10, poster)}</div>`),
        mensagens: () => pagina(`<div class="chat"><aside class="chat-lateral"><div class="chat-lateral-topo"><span class="btn-icone chat-sair"><i class="bi bi-arrow-left"></i></span><h1 class="chat-titulo">${t('6rem')}</h1>${b('btn-icone')}${b('btn-icone')}</div><div class="chat-filtro">${pilula('5.6rem', '2.05rem')}${pilula('6.2rem', '2.05rem')}</div><div class="chat-lista">${vezes(7, conversa)}</div></aside><section class="chat-janela"></section></div>`),
        notificacoes: () => pagina(cabeca('min(13rem, 45vw)', botao('8.9rem', 'btn-pilula btn-sm')) + `<div class="notif-pagina">${vezes(7, notificacao)}</div>`, 'page-narrow'),
        post: () => pagina(`${chip}<article class="post-card post-completo"><header class="post-autor">${b('analise-avatar')}${t('5rem')}${t('8rem')}</header><h1 class="post-titulo">${t('60%')}</h1><div class="post-conteudo"><p>${t('75%')}<span class="esq-so-cel"><br>${t('45%')}</span></p></div><footer class="post-rodape">${pilula('6.3rem', '2.05rem')}${pilula('3.3rem', '2.05rem')}</footer></article>
            <section class="post-comentarios"><div class="analises-topo">${rotulo('7rem')}</div><div class="comentar-form">${campo('3.7rem')}<div class="comentar-rodape"><span class="feed-contador">&nbsp;</span>${botao('7rem', '')}</div></div></section>`, 'post-pagina'),
        postFeed: () => pagina(`<div class="feed-lista">${postFeed(0)}</div><section class="feed-comentarios"><h2>${t('6rem')}</h2><div class="feed-comentar">${campo('3.9rem')}<div class="feed-comentar-rodape"><span></span>${botao('6rem', 'btn-sm')}</div></div></section>`, 'page-narrow feed-post-pagina'),
        usuarios: () => pagina(cabeca('8rem') + membros(8, `<div class="painel-titulo">${t('7rem')}</div>${b('membros-busca', 'height:2.5rem')}${filtros('5.2rem', '5.4rem', '6rem', '6.6rem', '6rem')}`)),
        denuncias: () => central('denuncias', ['7.4em', '9em', '8em'], '10rem', `<div class="denuncias-lista">${vezes(3, denuncia)}</div>`, filtros('6.5rem', '7.4rem')),
        comentariosRetidos: () => central('comentariosRetidos', ['8.6em', '8em', '5.5em'], 'min(20rem, 78vw)', `<div class="denuncias-lista">${vezes(2, denuncia)}</div>`),
        sugestoes: () => central('sugestoes', ['7.9em', '8.2em', '7.3em'], 'min(21rem, 78vw)', `<div class="denuncias-lista">${vezes(2, denuncia)}</div>`),
        gerenciarComunidade: () => pagina(cabeca('min(22rem, 78vw)', chip) + `<div class="gerenciar-layout"><div><div class="analises-abas gerenciar-abas">${b('esq-gerenciar invisible')}</div>${membros(5, filtros('4.9rem', '5rem'), false)}</div>
            <aside class="gerenciar-lateral">${pilula('100%', '2.45rem')}<div class="painel"><div class="painel-titulo">${t('4.5rem')}</div><ul class="comu-info"><li>${t('90%')}</li><li>${t('100%')}</li><li>${t('75%')}</li></ul></div><div class="painel"><div class="painel-titulo">${t('7rem')}</div><p class="painel-dica">${ts('100%', '80%')}</p>${pilula('100%', '2.45rem')}</div></aside></div>`),
        criarLista: () => formularioLista(`<div class="mb-3">${b('', 'height:13.3rem')}</div>`),
        editarLista: () => formularioLista(''),
        cadastroComunidades: () => formularioComunidade(''),
        comunidadeEdit: () => formularioComunidade(chip, chave, '<div class="mt-4"></div>'),
        publicarComunidade: () => pagina(cabeca('min(17rem, 57vw)', chip) + `<div class="criar-unico"><div class="painel criar-form">${b('mb-4', 'height:3.2rem')}${b('', 'height:19rem')}${acoes}</div></div>`, 'page-centro'),
        editarPerfil: () => `${seta}<main class="container page-narrow">${cabeca('min(15rem, 60vw)')}<div class="nav conta-abas">${['5.4rem', '5.8rem', '8rem', '7rem'].map(l => pilula(l, '2.4rem')).join('')}</div><section class="card-soft mb-4"><div class="foto-editar mb-3">${b('foto-editar-avatar esq-foto', 'width:84px;height:84px')}<div>${ts('6.4rem', '9rem')}<div class="foto-editar-acoes">${botao('8.4rem', 'btn-pilula btn-sm')}</div></div></div>${item('8rem')}${item('4rem', campo(texto))}
            <div class="mb-3"><span class="form-label">${t('8rem')}</span><div class="banner-opcoes">${vezes(12, `<span class="banner-opcao">${b('', 'aspect-ratio:3')}<span>${t('3rem')}</span></span>`)}</div></div></section></main>`,
        termos: () => `${seta}<main class="container doc-page"><article class="terms"><p class="terms-kicker">${t('12rem')}</p><h1>${t('85%')}<span class="esq-so-cel"><br>${t('50%')}</span></h1><p>${t('70%')}<span class="esq-so-cel"><br>${t('40%')}</span></p><aside class="terms-summary"><h2>${t('4rem')}</h2><p>${t('70%')}</p><ul>${vezes(4, i => `<li>${t(varia(i, '80%', '95%', '70%'))}<span class="esq-so-cel"><br>${ts('100%', '55%')}</span></li>`)}</ul></aside>${vezes(4, `<p>${ts('100%', '97%', '65%')}</p>`)}</article></main>`,
        app: () => `${seta}<main class="container doc-page"><div class="install-hero text-center">${b('install-icon', 'width:96px;height:96px;margin-inline:auto')}<h1>${t('16rem')}</h1><p>${t('13rem')}</p></div><div class="install-steps">${vezes(3, `<section class="card-soft"><h2>${t('6rem')}</h2><p>${ts('100%', '80%', '95%', '60%', '85%')}</p></section>`)}</div></main>`,
        login: () => login,
        cadastro: () => cadastro,
        login2fa: () => senha, esqueciSenha: () => senha, redefinirSenha: () => senha,
        verificarEmail: () => aviso(`<h1 class="auth-title">${t('13rem')}</h1><esq-b class="alert">&nbsp;</esq-b>`),
        sucessoCadastro: () => aviso(`<i class="bi bi-envelope-check display-4 esq-icone"></i><h1 class="auth-title mt-2">${t('8rem')}</h1><p class="auth-sub">${ts('90%', '45%')}</p>`),
        proc: () => login, // sair leva à tela de entrar
    };
    FORMAS.centralAnalisesPost = FORMAS.centralAnalisesAvaliacao = FORMAS.comentariosRetidos;

    // /filme/598, filme.php?id=598 e /filmes levam ao nome da página
    window.paginaDe = url => url.pathname.slice(new URL(document.baseURI).pathname.length).split('/')[0].replace(/\.php$/, '') || 'index';
    window.esqueletoDe = url => FORMAS[paginaDe(url)]?.(url) ?? pagina(cabeca('12rem') + `<p>${ts('100%', '92%', '60%')}</p>`, 'page-narrow');

    // trechos que carregam dentro da página. A fase vem do relógio: brilhos ligados em momentos diferentes andam juntos
    const PECAS = { analise, postFeed, conversa, escolha, achado, bolha: i => b('chat-msg' + (i % 2 ? ' minha' : ''), `width:${varia(i, '55%', '40%', '35%', '50%', '62%')};height:3.6rem`) };
    window.esqueletoFase = () => `--esq-fase:-${Date.now() % 2600}ms`;
    window.esqueletoTrecho = (peca, n, classe = '') => `<div class="esq-trecho ${classe}" aria-hidden="true" style="${esqueletoFase()}">${PECAS[peca] ? vezes(n, PECAS[peca]) : RESULTADOS[peca]}</div>`;
    // só aparece se a resposta demorar; devolve a função que tira
    window.esqueletoEspera = (alvo, peca, n, classe) => {
        const espera = setTimeout(() => alvo.insertAdjacentHTML('beforeend', esqueletoTrecho(peca, n, classe)), 200);
        return () => { clearTimeout(espera); alvo.querySelector(':scope > .esq-trecho')?.remove(); };
    };
})();
// navegador sem transição entre páginas (Firefox, iPhone antigo): o CSS faz uma entrada simples. Aqui porque roda antes de a página aparecer
// (se o esqueleto desta página já estava na tela, o conteúdo entra no lugar dele: sem deslizar e sem a entrada em sequência)
let veioDoEsqueleto = false;
try { veioDoEsqueleto = !!sessionStorage.getItem('esqueleto'); sessionStorage.removeItem('esqueleto'); } catch { /* sem armazenamento: entra como sempre */ }
if (veioDoEsqueleto) document.documentElement.classList.add('pronto');
else if (!('onpagereveal' in window)) document.documentElement.classList.add('sem-transicao');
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
    if (veioDoEsqueleto && !guardada) return e.viewTransition.types.add('chegou');
    const abas = ['index', 'filmes', 'comunidades', 'listas', 'perfil'];
    const [de, para] = [from, entry].map(x => abas.indexOf(paginaDe(new URL(x.url))));
    const volta = navigationType === 'traverse' ? entry.index < from.index : de >= 0 && para >= 0 && para < de;
    e.viewTransition.types.add(volta ? 'volta' : 'avanca');
});
