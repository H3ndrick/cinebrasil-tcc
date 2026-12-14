// Chat: lista de conversas (aceitas e solicitações), conversa aberta com atualização a cada 3s,
// nova conversa privada (vira solicitação para a outra pessoa) e grupos.
(() => {
    const raiz = document.getElementById('chat');
    const EU = Number(raiz.dataset.eu);
    const lista = document.getElementById('chatLista');
    const janela = document.getElementById('chatJanela');
    const WS = 'ws/chat/wsChat.php';
    let conversas = [], filtro = 'aceito', aberta = null, ultimoId = 0, estado = '';

    const get = async (params) => (await fetch(`${WS}?${new URLSearchParams(params)}`)).json();
    async function post(params) {
        const dados = new FormData();
        Object.entries(params).forEach(([k, v]) => [].concat(v).forEach(x => dados.append(Array.isArray(v) ? k + '[]' : k, x)));
        const r = await (await fetch(WS, { method: 'POST', body: dados })).json();
        if (!r.sucess) throw new Error(r.mensagem || 'Algo deu errado.');
        return r;
    }
    const hora = d => new Date(d.replace(' ', 'T')).toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
    const avatar = c => c.grupo
        ? `<span class="chat-avatar grupo"><i class="bi bi-people-fill"></i></span>`
        : `<img class="chat-avatar" src="${esc(c.foto)}" alt="">`;

    // ---------- lista ----------
    async function carregarLista() {
        const r = await get({ acao: 'lista' });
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
            <p>${esc(m.texto)}</p><time>${hora(m.criada_em)}</time></div>`;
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
            <form class="chat-envio" id="chatEnvio">
                <textarea rows="1" maxlength="2000" placeholder="Mensagem" aria-label="Mensagem" required></textarea>
                <button type="submit" class="btn btn-primary" aria-label="Enviar"><i class="bi bi-send-fill"></i></button>
            </form>`;
    }

    async function abrir(id) {
        const r = await get({ acao: 'mensagens', id });
        if (!r.sucess) return;
        const c = r.conversa;
        aberta = id;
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
            <div class="chat-mensagens" id="chatMensagens">${r.mensagens.map(m => bolha(m, c.grupo)).join('') || '<p class="chat-lista-vazia">Nenhuma mensagem ainda.</p>'}</div>
            <footer class="chat-rodape">${rodape(c)}</footer>`;
        rolarFim();
        janela.querySelector('textarea')?.focus();
        const item = conversas.find(x => x.id === id);
        if (item) { item.nao_lidas = 0; filtro = item.meu_status; }
        document.querySelectorAll('[data-filtro]').forEach(x => x.setAttribute('aria-selected', x.dataset.filtro === filtro));
        desenharLista();
        history.replaceState(null, '', `mensagens.php?c=${id}`);
    }

    const rolarFim = () => { const m = document.getElementById('chatMensagens'); if (m) m.scrollTop = m.scrollHeight; };

    async function atualizarAberta() {
        if (!aberta) return;
        const r = await get({ acao: 'mensagens', id: aberta, depois: ultimoId });
        if (!r.sucess) { aberta = null; janela.innerHTML = '<div class="chat-vazio"><i class="bi bi-envelope"></i><p>Esta conversa não está mais disponível.</p></div>'; return carregarLista(); }
        const c = r.conversa;
        if (c.meu_status + c.outro_status + c.bloqueada !== estado) return abrir(aberta); // mudou (aceitou, bloqueou...)
        if (!r.mensagens.length) return;
        const caixa = document.getElementById('chatMensagens');
        const noFim = caixa.scrollHeight - caixa.scrollTop - caixa.clientHeight < 80;
        caixa.querySelector('.chat-lista-vazia')?.remove();
        caixa.insertAdjacentHTML('beforeend', r.mensagens.filter(m => !caixa.querySelector(`[data-id="${m.id}"]`)).map(m => bolha(m, c.grupo)).join(''));
        ultimoId = r.mensagens[r.mensagens.length - 1].id;
        if (noFim) rolarFim();
    }

    janela.addEventListener('submit', async e => {
        if (e.target.id !== 'chatEnvio') return;
        e.preventDefault();
        const campo = e.target.querySelector('textarea');
        const texto = campo.value.trim();
        if (!texto) return;
        campo.value = '';
        try {
            await post({ acao: 'enviar', id: aberta, texto });
            await atualizarAberta();
            rolarFim();
            carregarLista();
        } catch (err) {
            campo.value = texto;
            alert(err.message);
        }
    });
    // Enter envia, Shift+Enter quebra a linha
    janela.addEventListener('keydown', e => {
        if (e.key === 'Enter' && !e.shiftKey && e.target.matches('#chatEnvio textarea')) {
            e.preventDefault();
            e.target.form.requestSubmit();
        }
    });

    const CONFIRMAR = {
        recusar: { titulo: 'Recusar a solicitação?', texto: 'A conversa é apagada. A pessoa pode mandar outra solicitação depois.', botao: 'Recusar', icone: 'bi-x-lg', tipo: 'perigo' },
        bloquear: { titulo: 'Bloquear esta pessoa?', texto: 'A conversa é apagada e ela não consegue mais falar com você nem ver seu perfil.', botao: 'Bloquear', icone: 'bi-slash-circle', tipo: 'perigo' },
        sair: { titulo: 'Sair do grupo?', texto: 'Você deixa de receber as mensagens do grupo.', botao: 'Sair', icone: 'bi-box-arrow-right', tipo: 'perigo' },
    };
    janela.addEventListener('click', async e => {
        if (e.target.closest('.chat-voltar')) { raiz.classList.remove('aberta'); return; }
        const b = e.target.closest('[data-acao]');
        if (!b) return;
        const acao = b.dataset.acao;
        if (CONFIRMAR[acao] && !await confirmar(CONFIRMAR[acao])) return;
        try {
            await post({ acao, id: aberta });
            if (acao === 'aceitar') { await carregarLista(); return abrir(aberta); }
            aberta = null;
            raiz.classList.remove('aberta');
            janela.innerHTML = '<div class="chat-vazio"><i class="bi bi-envelope"></i><p>Escolha uma conversa ou comece uma nova.</p></div>';
            history.replaceState(null, '', 'mensagens.php');
            carregarLista();
        } catch (err) { alert(err.message); }
    });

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

    // ---------- início ----------
    (async () => {
        if (Number(raiz.dataset.com)) { // veio do botão "Mensagem" de um perfil
            try { const r = await post({ acao: 'iniciar', idUsuario: raiz.dataset.com }); raiz.dataset.abrir = r.id; }
            catch (err) { alert(err.message); }
        }
        await carregarLista();
        if (Number(raiz.dataset.abrir)) abrir(Number(raiz.dataset.abrir));
    })();
    setInterval(atualizarAberta, 3000);
    setInterval(carregarLista, 10000);
})();
