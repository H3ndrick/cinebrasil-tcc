// Chat: lista de conversas (aceitas e solicitações), conversa aberta com atualização a cada 3s,
// nova conversa privada (vira solicitação para a outra pessoa) e grupos.
(() => {
    const raiz = document.getElementById('chat');
    const EU = Number(raiz.dataset.eu);
    const lista = document.getElementById('chatLista');
    const janela = document.getElementById('chatJanela');
    const WS = 'ws/chat/wsChat.php';
    let conversas = [], filtro = 'aceito', aberta = null, ultimoId = 0, estado = '', visto = [], emGrupo = false;
    let mudancas = 0; // a tela mudou (outra conversa, resposta aplicada, envio, exclusão): a consulta que saiu antes disso é velha e tiraria mensagens que existem

    const VAZIO = '<div class="chat-vazio"><i class="bi bi-envelope"></i><p>Escolha uma conversa ou comece uma nova.</p></div>';
    const SEM_MENSAGENS = '<p class="chat-lista-vazia">Nenhuma mensagem ainda.</p>';
    const EXCLUIR = '<button type="button" class="btn-icone chat-excluir" aria-label="Excluir mensagem" title="Excluir"><i class="bi bi-trash3"></i></button>';
    const get = async (params) => (await fetch(`${WS}?${new URLSearchParams(params)}`)).json();
    async function post(params) {
        const dados = new FormData();
        Object.entries(params).forEach(([k, v]) => [].concat(v).forEach(x => dados.append(Array.isArray(v) ? k + '[]' : k, x)));
        // keepalive: sair da página logo depois de agir (enviar, aceitar...) não cancela o pedido
        const r = await (await fetch(WS, { method: 'POST', body: dados, keepalive: true })).json();
        if (!r.sucess) throw new Error(r.mensagem || 'Algo deu errado.');
        return r;
    }
    const hora = d => new Date(d.replace(' ', 'T')).toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
    const avatar = c => c.grupo
        ? `<span class="chat-avatar grupo"><i class="bi bi-people-fill"></i></span>`
        : `<img class="chat-avatar" src="${esc(c.foto)}" alt="">`;

    lista.innerHTML = `<li>${esqueletoTrecho('conversa', 7)}</li>`;

    // ---------- lista ----------
    let vezLista = 0;
    async function carregarLista() {
        const minha = ++vezLista;
        const r = await get({ acao: 'lista' });
        if (minha !== vezLista) return; // já saiu um pedido mais novo: esta resposta pode trazer uma mensagem apagada
        conversas = r.conversas;
        const pendentes = conversas.filter(c => c.meu_status === 'pendente').length;
        const qnt = document.getElementById('qntSolicitacoes');
        qnt.textContent = pendentes;
        qnt.hidden = !pendentes;
        const badge = document.getElementById('chatBadge');
        if (badge) { badge.textContent = r.pendencias; badge.hidden = !r.pendencias; }
        desenharLista();
    }

    function desenharLista() {
        const visiveis = conversas.filter(c => c.meu_status === filtro);
        lista.innerHTML = visiveis.map(c => `
            <li><button type="button" class="chat-item${c.id === aberta ? ' ativa' : ''}${c.nao_lidas ? ' nova' : ''}" data-id="${c.id}">
                ${avatar(c)}
                <span class="chat-item-texto">
                    <strong>${esc(c.nome)}</strong>
                    <small>${c.ultima ? (c.grupo && c.ultima.username ? esc(c.ultima.username) + ': ' : (c.ultima.id_usuario == EU ? 'Você: ' : '')) + esc(c.ultima.texto) : (c.grupo ? `${c.membros.length} membros` : 'Sem mensagens')}</small>
                </span>
                ${c.nao_lidas ? `<span class="chat-qnt">${c.nao_lidas}</span>` : ''}
            </button></li>`).join('')
            || `<li class="chat-lista-vazia">${filtro === 'pendente' ? 'Nenhuma solicitação.' : 'Nenhuma conversa.'}</li>`;
    }

    document.querySelectorAll('[data-filtro]').forEach(b => b.addEventListener('click', () => {
        filtro = b.dataset.filtro;
        document.querySelectorAll('[data-filtro]').forEach(x => x.setAttribute('aria-selected', x === b));
        desenharLista();
    }));
    lista.addEventListener('click', e => {
        const item = e.target.closest('.chat-item');
        if (item) abrir(Number(item.dataset.id));
    });

    // ---------- conversa aberta ----------
    function bolha(m, grupo) {
        const minha = m.id_usuario == EU;
        return `<div class="chat-msg${minha ? ' minha' : ''}" data-id="${m.id}">
            ${grupo && !minha ? `<small class="chat-msg-autor">${esc(m.username || 'Usuário removido')}</small>` : ''}
            <p>${esc(m.texto)}</p><time>${hora(m.criada_em)}</time>${minha ? EXCLUIR : ''}</div>`;
    }

    // a que falhou e foi reenviada fica no meio da tela com o id mais novo: a ordem da tela não serve
    const idsNaTela = () => [...janela.querySelectorAll('.chat-msg[data-id]')].map(b => Number(b.dataset.id));

    // "Visto" embaixo da última mensagem, só quando ela é minha e já foi lida
    function textoVisto(id) {
        const quem = visto.filter(v => v.ate >= id);
        if (!quem.length) return '';
        if (emGrupo) {
            if (quem.length > 1 && quem.length === visto.length) return 'Visto por todos';
            return 'Visto por ' + quem.slice(0, 3).map(v => v.username).join(', ') + (quem.length > 3 ? ` +${quem.length - 3}` : '');
        }
        const ha = quem[0].ha, min = Math.floor(ha / 60), h = Math.floor(min / 60), dias = Math.floor(h / 24);
        if (ha === null) return 'Visto';
        return 'Visto ' + (dias ? `há ${dias} ${dias > 1 ? 'dias' : 'dia'}` : h ? `há ${h} h` : min ? `há ${min} min` : 'agora');
    }
    function mostrarVisto() {
        const caixa = document.getElementById('chatMensagens');
        if (!caixa) return;
        const texto = [...caixa.querySelectorAll('.chat-msg')].at(-1)?.matches('.minha[data-id]') ? textoVisto(Math.max(...idsNaTela())) : '';
        let linha = caixa.querySelector('.chat-visto');
        if (!texto) return linha?.remove();
        const fim = noFim(caixa);
        if (!linha) { linha = document.createElement('small'); linha.className = 'chat-visto'; }
        if (linha.textContent !== texto) linha.textContent = texto;
        if (caixa.lastElementChild !== linha) { caixa.append(linha); if (fim) rolarFim(); }
    }
    // tira bolhas apagadas; a conversa pode ficar vazia
    function tirarBolhas(bolhas) {
        const caixa = document.getElementById('chatMensagens');
        bolhas.forEach(b => b.remove());
        if (caixa && !caixa.querySelector('.chat-msg')) caixa.innerHTML = SEM_MENSAGENS;
        mostrarVisto();
        carregarLista();
    }

    function rodape(c) {
        if (c.meu_status === 'pendente') {
            const quem = c.grupo ? `Você foi convidado para o grupo <strong>${esc(c.nome)}</strong>.` : `<strong>${esc(c.nome)}</strong> quer conversar com você.`;
            return `<div class="chat-solicitacao">
                <p>${quem}</p>
                <div class="chat-solicitacao-acoes">
                    <button type="button" class="btn btn-primary btn-sm" data-acao="aceitar"><i class="bi bi-check-lg"></i> Aceitar</button>
                    <button type="button" class="btn btn-outline-light btn-sm" data-acao="recusar">Recusar</button>
                    ${c.grupo ? '' : `<button type="button" class="btn btn-outline-light btn-sm" data-denunciar="usuario" data-id-usuario="${c.id_outro}" data-nome="${esc(c.nome)}"><i class="bi bi-flag"></i> Denunciar</button>
                    <button type="button" class="btn btn-outline-danger btn-sm" data-acao="bloquear"><i class="bi bi-slash-circle"></i> Bloquear</button>`}
                </div></div>`;
        }
        if (c.bloqueada) return '<p class="chat-aviso"><i class="bi bi-slash-circle"></i> Não é possível enviar mensagens nesta conversa.</p>';
        return `${c.outro_status === 'pendente' ? `<p class="chat-aviso"><i class="bi bi-hourglass-split"></i> ${esc(c.nome)} ainda não aceitou sua solicitação.</p>` : ''}
            <small class="chat-contador" hidden></small>
            <form class="chat-envio" id="chatEnvio">
                <textarea rows="1" maxlength="500" enterkeyhint="send" placeholder="Mensagem" aria-label="Mensagem" required></textarea>
                <button type="submit" class="btn btn-primary" aria-label="Enviar"><i class="bi bi-send-fill"></i></button>
            </form>`;
    }

    let vez = 0, guardada = null; // guardada: a conversa que estava na tela, enquanto o contorno ocupa o lugar dela
    async function abrir(id) {
        const minha = ++vez;
        // conversa demorando: marca a escolhida e mostra o contorno das bolhas
        const espera = setTimeout(() => {
            if (minha !== vez) return;
            lista.querySelectorAll('.chat-item').forEach(i => i.classList.toggle('ativa', Number(i.dataset.id) === id));
            if (aberta === id) return;
            guardada ??= [...janela.childNodes];
            raiz.classList.add('aberta'); // no celular a conversa abre já com o contorno
            janela.innerHTML = `<header class="chat-topo"><button type="button" class="btn-icone chat-voltar" aria-label="Voltar"><i class="bi bi-arrow-left"></i></button>
                <esq-b class="chat-avatar"></esq-b><span class="chat-topo-texto"><strong><esq-t style="width:7rem"></esq-t></strong></span></header>
                <div class="chat-mensagens">${esqueletoTrecho('bolha', 6, 'chat-mensagens')}</div>`;
        }, 200);
        let r;
        try { r = await get({ acao: 'mensagens', id }); }
        catch { r = {}; } // sem rede
        clearTimeout(espera);
        if (minha !== vez) return; // já escolheram outra conversa
        if (!r.sucess) { raiz.classList.toggle('aberta', !!aberta); // devolve a tela como estava, com o rascunho e o que não foi enviado
            if (guardada) { janela.replaceChildren(...guardada); rolarFim(); }
            guardada = null;
            r.mensagem ? carregarLista() : desenharLista();
            return falhou(r.mensagem);
        }
        guardada = null;
        const c = r.conversa;
        aberta = id;
        mudancas++;
        visto = r.visto;
        emGrupo = c.grupo;
        ultimoId = r.mensagens.length ? r.mensagens[r.mensagens.length - 1].id : 0;
        estado = c.meu_status + c.outro_status + c.bloqueada;
        raiz.classList.add('aberta');
        const membros = c.grupo ? c.membros.map(m => esc(m.username) + (m.status === 'pendente' ? ' (convidado)' : '')).join(', ') : '';
        janela.innerHTML = `
            <header class="chat-topo">
                <button type="button" class="btn-icone chat-voltar" aria-label="Voltar"><i class="bi bi-arrow-left"></i></button>
                ${c.grupo ? avatar(c) : `<a href="perfil.php?id=${c.id_outro}">${avatar(c)}</a>`}
                <span class="chat-topo-texto">
                    ${c.grupo ? `<strong>${esc(c.nome)}</strong><small>${membros}</small>` : `<a href="perfil.php?id=${c.id_outro}"><strong>${esc(c.nome)}</strong></a>`}
                </span>
                ${c.grupo && c.meu_status === 'aceito' ? '<button type="button" class="btn btn-outline-light btn-sm" data-acao="sair"><i class="bi bi-box-arrow-right"></i> Sair do grupo</button>' : ''}
            </header>
            <div class="chat-mensagens" id="chatMensagens">${r.mensagens.map(m => bolha(m, c.grupo)).join('') || SEM_MENSAGENS}</div>
            <footer class="chat-rodape">${rodape(c)}</footer>`;
        mostrarVisto();
        rolarFim();
        focarCampo();
        const item = conversas.find(x => x.id === id);
        if (item) { item.nao_lidas = 0; filtro = item.meu_status; }
        document.querySelectorAll('[data-filtro]').forEach(x => x.setAttribute('aria-selected', x.dataset.filtro === filtro));
        desenharLista();
        history.replaceState(null, '', `mensagens.php?c=${id}`);
    }

    const focarCampo = () => { if (matchMedia('(min-width: 768px)').matches) janela.querySelector('textarea')?.focus(); }; // no celular o teclado só abre quando a pessoa toca no campo
    const rolarFim = () => { const m = document.getElementById('chatMensagens'); if (m) m.scrollTop = m.scrollHeight; };

    const noFim = caixa => caixa.scrollHeight - caixa.scrollTop - caixa.clientHeight < 80;

    async function atualizarAberta() {
        if (document.hidden) return; // consultar marca como vista: só com a conversa na frente da pessoa
        if (!aberta || guardada || janela.querySelector('.chat-msg.pendente')) return; // enviando: o envio mostra a mensagem, sem duplicar
        const antes = vez, mudancasAntes = mudancas;
        const r = await get({ acao: 'mensagens', id: aberta, depois: ultimoId, desde: Math.min(...idsNaTela(), ultimoId) });
        if (antes !== vez || mudancasAntes !== mudancas) return; // resposta velha
        mudancas++;
        if (!r.sucess) { aberta = null; janela.innerHTML = '<div class="chat-vazio"><i class="bi bi-envelope"></i><p>Esta conversa não está mais disponível.</p></div>'; return carregarLista(); }
        const c = r.conversa;
        if (c.meu_status + c.outro_status + c.bloqueada !== estado) return abrir(aberta); // mudou (aceitou, bloqueou...)
        const caixa = document.getElementById('chatMensagens');
        if (!caixa) return; // outra conversa está abrindo
        visto = r.visto;
        const existem = r.ids && new Set(r.ids);
        const apagadas = existem ? [...caixa.querySelectorAll('.chat-msg[data-id]')].filter(b => !existem.has(Number(b.dataset.id))) : [];
        if (apagadas.length) tirarBolhas(apagadas);
        if (!r.mensagens.length) return mostrarVisto();
        const fim = noFim(caixa);
        caixa.querySelector('.chat-lista-vazia')?.remove();
        // o envio chegou ao servidor mas a resposta se perdeu: a cópia real substitui a bolha "tentar de novo"
        r.mensagens.forEach(m => m.uid && caixa.querySelector(`.falhou[data-uid="${m.uid}"]`)?.remove());
        // os dois escrevendo juntos: a que chega agora pode ser mais antiga que a minha, já na tela
        r.mensagens.filter(m => !caixa.querySelector(`[data-id="${m.id}"]`)).forEach(m => {
            const seguinte = [...caixa.querySelectorAll('.chat-msg[data-id]')].find(b => Number(b.dataset.id) > m.id);
            (seguinte ?? caixa).insertAdjacentHTML(seguinte ? 'beforebegin' : 'beforeend', bolha(m, c.grupo));
        });
        ultimoId = r.mensagens[r.mensagens.length - 1].id;
        mostrarVisto();
        if (fim) rolarFim();
    }

    // envio otimista: a bolha aparece na hora (pendente), vira normal quando o servidor confirma e,
    // se falhar, fica marcada com "tentar de novo". Sair da página não cancela (keepalive em post).
    async function enviar(el) {
        el.className = 'chat-msg minha pendente';
        el.querySelector('time').innerHTML = '<i class="bi bi-clock"></i>';
        try {
            const r = await post({ acao: 'enviar', id: el.dataset.conversa, texto: el.dataset.texto, uid: el.dataset.uid });
            mudancas++;
            const jaVeio = el.parentElement?.querySelector(`[data-id="${r.id}"]`); // o 3s de atualização pode ter trazido antes
            if (jaVeio) { el.remove(); return mostrarVisto(); }
            el.className = 'chat-msg minha';
            el.dataset.id = r.id;
            el.querySelector('time').textContent = new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
            el.insertAdjacentHTML('beforeend', EXCLUIR);
            mostrarVisto();
            carregarLista();
        } catch (err) {
            el.className = 'chat-msg minha falhou';
            el.querySelector('time').innerHTML = `<button type="button" class="chat-reenviar">${err instanceof TypeError ? 'Sem conexão' : esc(err.message)} · tentar de novo</button>`;
        }
    }
    janela.addEventListener('submit', e => {
        if (e.target.id !== 'chatEnvio') return;
        e.preventDefault();
        const campo = e.target.querySelector('textarea');
        const texto = campo.value.trim();
        if (!texto) return;
        campo.value = '';
        contar(campo);
        const caixa = document.getElementById('chatMensagens');
        caixa.querySelector('.chat-lista-vazia')?.remove();
        const el = document.createElement('div');
        el.dataset.conversa = aberta;
        el.dataset.texto = texto;
        el.dataset.uid = crypto.randomUUID?.() ?? ([1e7] + -1e3 + -4e3 + -8e3 + -1e11).replace(/[018]/g, c => (c ^ Math.random() * 16 >> c / 4).toString(16)); // o reenvio leva o mesmo uid: o servidor não grava duas vezes
        el.innerHTML = `<p>${esc(texto)}</p><time></time>`;
        caixa.append(el);
        enviar(el); // já deixa a bolha pronta: o "Visto" e a rolagem contam com ela
        mostrarVisto();
        rolarFim();
        campo.focus(); // mantém o teclado aberto no celular
    });
    // tocar em enviar não tira o foco do campo (senão o teclado fecha a cada mensagem)
    janela.addEventListener('mousedown', e => { if (e.target.closest('#chatEnvio button')) e.preventDefault(); });
    const contar = campo => {
        const c = campo.closest('.chat-rodape').querySelector('.chat-contador'), tam = campo.value.length;
        const fim = noFim(document.getElementById('chatMensagens'));
        c.hidden = tam < 400;
        if (fim) rolarFim(); // a linha do contador encolhe a lista: mantém a última mensagem à vista
        c.textContent = `${tam}/500`;
        c.classList.toggle('perto', tam >= 480);
    };
    janela.addEventListener('input', e => { if (e.target.matches('#chatEnvio textarea')) contar(e.target); });
    // Enter envia, Shift+Enter quebra a linha
    janela.addEventListener('keydown', e => {
        if (e.key === 'Enter' && !e.shiftKey && e.target.matches('#chatEnvio textarea')) {
            e.preventDefault();
            e.target.form.requestSubmit();
        }
    });

    const CONFIRMAR = {
        apagar: { titulo: 'Excluir mensagem?', texto: 'Ela some para todos na conversa.', botao: 'Excluir', icone: 'bi-trash3', tipo: 'perigo' },
        recusar: { titulo: 'Recusar a solicitação?', texto: 'A conversa é apagada. A pessoa pode mandar outra solicitação depois.', botao: 'Recusar', icone: 'bi-x-lg', tipo: 'perigo' },
        bloquear: { titulo: 'Bloquear esta pessoa?', texto: 'A conversa é apagada e ela não consegue mais falar com você nem ver seu perfil.', botao: 'Bloquear', icone: 'bi-slash-circle', tipo: 'perigo' },
        sair: { titulo: 'Sair do grupo?', texto: 'Você deixa de receber as mensagens do grupo.', botao: 'Sair', icone: 'bi-box-arrow-right', tipo: 'perigo' },
    };
    janela.addEventListener('click', async e => {
        if (e.target.closest('.chat-voltar')) { // celular: da conversa para a lista
            vez++; guardada = null; // a que ainda estava abrindo não volta para a tela
            aberta = null;
            raiz.classList.remove('aberta');
            janela.innerHTML = VAZIO;
            history.replaceState(null, '', 'mensagens.php');
            desenharLista();
            return;
        }
        const reenviar = e.target.closest('.chat-reenviar');
        if (reenviar) { // vai para o fim: chega ao servidor como a mais nova
            const el = reenviar.closest('.chat-msg');
            el.parentElement.append(el);
            enviar(el);
            mostrarVisto();
            return rolarFim();
        }
        const tocada = e.target.closest('.chat-msg.minha[data-id]');
        if (e.target.closest('.chat-excluir')) return excluir(aberta, tocada.dataset.id);
        // celular: tocar na mensagem mostra o botão de excluir (selecionar o texto, não)
        if (!getSelection().toString()) {
            const antes = janela.querySelector('.chat-msg.tocada');
            antes?.classList.remove('tocada');
            if (tocada !== antes) tocada?.classList.add('tocada');
        }
        const b = e.target.closest('[data-acao]');
        if (!b) return;
        const acao = b.dataset.acao;
        if (CONFIRMAR[acao] && !await confirmar(CONFIRMAR[acao])) return;
        const id = aberta;
        try {
            await post({ acao, id });
            if (acao === 'aceitar') await carregarLista();
            if (aberta !== id) return carregarLista(); // voltou ou trocou de conversa enquanto isso
            if (acao === 'aceitar') return abrir(id);
            aberta = null;
            raiz.classList.remove('aberta');
            janela.innerHTML = VAZIO;
            history.replaceState(null, '', 'mensagens.php');
            carregarLista();
        } catch (err) { falhou(err.message); }
    });

    async function excluir(conversa, mensagem) {
        if (!await confirmar(CONFIRMAR.apagar)) return;
        try {
            await post({ acao: 'apagar', id: conversa, mensagem });
            mudancas++;
            tirarBolhas(janela.querySelectorAll(`.chat-msg[data-id="${mensagem}"]`));
            focarCampo();
        } catch (err) { falhou(err.message); }
    }

    // ---------- nova conversa / novo grupo ----------
    const modal = document.getElementById('modalNovaConversa');
    const busca = document.getElementById('buscaPessoa');
    const resultados = document.getElementById('chatBusca');
    const escolhidos = document.getElementById('chatEscolhidos');
    const erroNova = document.getElementById('novaConversaErro');
    let modo = 'privada', membros = new Map(), espera;

    modal.addEventListener('show.bs.modal', e => {
        modo = e.relatedTarget?.dataset.modo || 'privada';
        modal.classList.toggle('modo-grupo', modo === 'grupo');
        document.getElementById('novaConversaTitulo').textContent = modo === 'grupo' ? 'Novo grupo' : 'Nova mensagem';
        document.getElementById('formNovaConversa').reset();
        membros.clear(); escolhidos.innerHTML = ''; resultados.innerHTML = ''; erroNova.textContent = '';
    });
    modal.addEventListener('shown.bs.modal', () => (modo === 'grupo' ? document.getElementById('nomeGrupo') : busca).focus());

    busca.addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(async () => {
            const r = await get({ acao: 'usuarios', q: busca.value.trim() });
            resultados.innerHTML = (r.usuarios || []).map(u => `
                <li><button type="button" data-usuario="${u.id}" data-nome="${esc(u.username)}"><img src="${esc(u.foto)}" alt=""> ${esc(u.username)}</button></li>`).join('')
                || (busca.value.trim().length > 1 ? '<li class="chat-lista-vazia">Ninguém encontrado.</li>' : '');
        }, 250);
    });

    resultados.addEventListener('click', async e => {
        const b = e.target.closest('[data-usuario]');
        if (!b) return;
        if (modo === 'grupo') {
            membros.set(b.dataset.usuario, b.dataset.nome);
            escolhidos.innerHTML = [...membros].map(([id, nome]) => `<button type="button" class="chat-chip" data-tirar="${id}">${esc(nome)} <i class="bi bi-x"></i></button>`).join('');
            busca.value = ''; resultados.innerHTML = ''; busca.focus();
            return;
        }
        try {
            const r = await post({ acao: 'iniciar', idUsuario: b.dataset.usuario });
            bootstrap.Modal.getInstance(modal).hide();
            await carregarLista();
            abrir(r.id);
        } catch (err) { erroNova.textContent = err.message; }
    });
    escolhidos.addEventListener('click', e => {
        const b = e.target.closest('[data-tirar]');
        if (b) { membros.delete(b.dataset.tirar); b.remove(); }
    });
    document.getElementById('formNovaConversa').addEventListener('submit', async e => {
        e.preventDefault();
        if (modo !== 'grupo') return;
        try {
            const r = await post({ acao: 'grupo', nome: document.getElementById('nomeGrupo').value, membros: [...membros.keys()] });
            bootstrap.Modal.getInstance(modal).hide();
            await carregarLista();
            abrir(r.id);
        } catch (err) { erroNova.textContent = err.message; }
    });

    // ---------- celular ----------
    // seta da lista: sai da tela de chats (volta para a página anterior do site, ou para o início)
    document.querySelector('.chat-sair').addEventListener('click', e => {
        const antes = document.referrer ? new URL(document.referrer) : null;
        if (e.ctrlKey || e.metaKey || !antes || antes.origin !== location.origin || history.length < 2
            || /\/(login|login2fa|cadastro|mensagens)(\.php)?$/.test(antes.pathname)) return;
        e.preventDefault();
        history.back();
    });
    // o teclado só encolhe a janela visual: a tela do chat acompanha (altura e topo no CSS), então o campo
    // fica logo acima do teclado e a lista de mensagens rola sozinha, sem a página pular
    const vv = window.visualViewport;
    if (vv) {
        const acompanhar = () => {
            const caixa = document.getElementById('chatMensagens');
            const fim = caixa && noFim(caixa);
            raiz.style.setProperty('--vv-h', vv.height + 'px');
            raiz.style.setProperty('--vv-top', vv.offsetTop + 'px');
            if (fim) rolarFim();
        };
        vv.addEventListener('resize', acompanhar);
        vv.addEventListener('scroll', acompanhar);
        acompanhar();
    }

    // ---------- início ----------
    (async () => {
        if (Number(raiz.dataset.com)) { // veio do botão "Mensagem" de um perfil
            try { const r = await post({ acao: 'iniciar', idUsuario: raiz.dataset.com }); raiz.dataset.abrir = r.id; }
            catch (err) { falhou(err.message); }
        }
        try { await carregarLista(); }
        catch { lista.innerHTML = '<li class="chat-lista-vazia">Não foi possível carregar suas conversas agora.</li>'; } // tenta de novo em 10s
        if (!Number(raiz.dataset.abrir)) return;
        // aberta em segundo plano: abrir marca como vista, então espera a aba aparecer
        if (document.hidden) await new Promise(pronto => document.addEventListener('visibilitychange', pronto, { once: true }));
        abrir(Number(raiz.dataset.abrir));
    })();
    setInterval(atualizarAberta, 3000);
    document.addEventListener('visibilitychange', atualizarAberta);
    setInterval(carregarLista, 10000);
})();
