// Service worker do app: só notificações push. Sem handler de fetch de propósito: nada é guardado em cache.
self.addEventListener('install', () => self.skipWaiting());

const chamar = dados => fetch('ws/usuario/wsPush.php', { method: 'POST', body: new URLSearchParams(dados) }).then(r => r.json());

// o push chega vazio: pergunta ao site o que há de novo (com o cookie de quem está logado)
async function avisar() {
    let itens = [];
    try {
        const inscricao = await registration.pushManager.getSubscription();
        itens = (await chamar({ acao: 'novidades', endpoint: inscricao.endpoint })).itens || [];
    } catch { /* sem rede ou sem login: cai no aviso genérico */ }

    await Promise.all(itens.map(i => registration.showNotification('Cine Brasil',
        { body: i.corpo, icon: i.icone || 'assets/img/icon-192.png', tag: i.tag, renotify: true, data: { url: i.url } })));
    if (itens.length) return;

    // o navegador exige uma notificação visível a cada push: reexibe a atual em silêncio ou mostra uma genérica
    const [atual] = await registration.getNotifications();
    await registration.showNotification('Cine Brasil', atual
        ? { body: atual.body, icon: atual.icon, tag: atual.tag, data: atual.data, silent: true }
        : { body: 'Você tem novidades.', icon: 'assets/img/icon-192.png', tag: 'novidades', data: { url: 'index.php' } });
}

self.addEventListener('push', e => e.waitUntil(avisar()));

self.addEventListener('notificationclick', e => {
    e.notification.close();
    const url = new URL(e.notification.data?.url || 'index.php', registration.scope).href;
    // reaproveita a janela do site já aberta (a usada por último vem primeiro) e a leva até o destino
    e.waitUntil(clients.matchAll({ type: 'window' }).then(async ([aberta]) => {
        if (!aberta) return clients.openWindow(url);
        await aberta.focus();
        await aberta.navigate(url).catch(() => clients.openWindow(url));
    }));
});

// o navegador trocou a inscrição sozinho: registra a nova
self.addEventListener('pushsubscriptionchange', e => {
    if (!e.oldSubscription) return;
    e.waitUntil(registration.pushManager.subscribe(e.oldSubscription.options)
        .then(nova => chamar({ acao: 'inscrever', endpoint: nova.endpoint })));
});
