// Página de notificações: marca como lidas só as que aparecem (o destaque fica nesta visita) e carrega mais.
const lista = document.getElementById('notifPagina');
const botaoMais = document.getElementById('notifMais');
const selo = document.getElementById('notifBadge');

function marcarLidas(itens) {
    const dados = new URLSearchParams();
    [...itens].filter(n => n.classList.contains('nova')).forEach(n => dados.append('ids[]', n.dataset.id));
    if (!dados.size) return;
    fetch('ws/usuario/wsNotificacoes.php', { method: 'POST', body: dados, keepalive: true })
        .then(r => r.json())
        .then(r => { if (selo && r.sucess) { selo.textContent = r.notificacoes; selo.hidden = !r.notificacoes; } })
        .catch(() => {});
}
marcarLidas(lista.children);

botaoMais.addEventListener('click', async () => {
    botaoMais.disabled = true;
    try {
        const ultima = lista.lastElementChild; // o servidor continua depois dela (data e id), sem pular nem repetir
        const r = await (await fetch(`ws/usuario/wsNotificacoes.php?acao=lista&${new URLSearchParams({ em: ultima.dataset.em, id: ultima.dataset.id })}`)).json();
        if (!r.sucess) throw new Error();
        const antes = lista.children.length;
        lista.insertAdjacentHTML('beforeend', r.html);
        surgir([...lista.children].slice(antes));
        marcarLidas([...lista.children].slice(antes));
        botaoMais.hidden = r.fim;
    } catch {
        falhou('Não foi possível carregar mais agora.');
    }
    botaoMais.disabled = false;
});
