// Web Push: registra o service worker (sw.js) e cuida do botão "Notificações neste aparelho" (editarPerfil)
(async () => {
    const botao = document.getElementById('btnPush');
    const estado = document.getElementById('pushEstado');
    const avisar = texto => { if (estado) estado.textContent = texto; };
    const suporte = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

    if (!suporte) avisar('Este navegador não recebe notificações. No iPhone, instale o app e abra por ele.');
    if (!('serviceWorker' in navigator)) return;
    navigator.serviceWorker.register('sw.js').catch(() => {});
    if (document.querySelector('script[src*="visitante.js"]')) return; // sem login o wsPush só devolveria 401
    if (!suporte) return;

    const chamar = async (acao, endpoint) =>
        (await fetch('ws/usuario/wsPush.php', { method: 'POST', body: new URLSearchParams({ acao, endpoint }) })).json();

    const registro = await navigator.serviceWorker.ready;
    let inscricao = await registro.pushManager.getSubscription();
    let ativa = false;
    // roda em toda página de quem ativou: mantém a inscrição presa à sessão atual
    if (inscricao && Notification.permission === 'granted') {
        const r = await chamar('status', inscricao.endpoint);
        ativa = !!r.inscrito;
        // aparelho compartilhado: outra conta entrou sem a anterior sair, então ele deixa de receber os avisos dela
        if (r.sucess && !ativa) await inscricao.unsubscribe();
    }
    if (!botao) return;

    function desenhar() {
        const negada = Notification.permission === 'denied';
        botao.hidden = negada;
        botao.disabled = false;
        botao.textContent = ativa ? 'Desativar' : 'Ativar';
        botao.className = `btn btn-sm ${ativa ? 'btn-outline-light' : 'btn-primary'}`;
        if (negada) avisar('Notificações bloqueadas. Libere nas permissões do site, no navegador.');
    }
    desenhar();

    botao.addEventListener('click', async () => {
        botao.disabled = true;
        try {
            if (ativa) {
                await chamar('remover', inscricao.endpoint);
                await inscricao.unsubscribe();
                ativa = false;
                avisar('Notificações desativadas neste aparelho.');
            } else if (await Notification.requestPermission() === 'granted') {
                // uma inscrição antiga (de outra chave) impediria a nova
                await (await registro.pushManager.getSubscription())?.unsubscribe();
                inscricao = await registro.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: botao.dataset.chave });
                const r = await chamar('inscrever', inscricao.endpoint);
                if (!r.sucess) throw new Error(r.mensagem);
                ativa = true;
                avisar('Notificações ativadas neste aparelho.');
            }
        } catch {
            avisar('Não foi possível concluir. Tente de novo.');
        }
        desenhar();
    });
})().catch(() => {});
