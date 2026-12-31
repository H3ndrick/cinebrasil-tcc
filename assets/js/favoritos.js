// Coração de favoritos (filme.php e pessoa.php) e interruptor "mostrar meus favoritos" (perfil.php e editarPerfil.php)
const enviarFavorito = async campos => {
    const dados = new FormData();
    for (const [k, v] of Object.entries(campos)) dados.append(k, v);
    const r = await (await fetch('ws/usuario/wsFavorito.php', { method: 'POST', body: dados })).json();
    if (!r.sucess) throw new Error(r.mensagem);
    return r;
};

const pintarCoracao = (botao, favorito) => {
    botao.classList.toggle('ativo', favorito);
    botao.setAttribute('aria-pressed', favorito);
    botao.querySelector('i').className = 'bi ' + (favorito ? 'bi-heart-fill' : 'bi-heart');
    botao.querySelector('span').textContent = favorito ? 'Favoritado' : 'Favoritar';
};

// otimista: muda na hora e volta atrás se o servidor recusar
document.addEventListener('click', async e => {
    const botao = e.target.closest('[data-favoritar]');
    if (!botao || botao.disabled) return;
    const marcar = botao.getAttribute('aria-pressed') !== 'true';
    pintarCoracao(botao, marcar);
    botao.disabled = true;
    try {
        pintarCoracao(botao, (await enviarFavorito({ acao: botao.dataset.favoritar, id: botao.dataset.id })).favorito);
    } catch (erro) {
        pintarCoracao(botao, !marcar);
        falhou(erro.message);
    } finally {
        botao.disabled = false;
    }
});

document.querySelectorAll('[data-favoritos-publicos]').forEach(chave => chave.addEventListener('change', async () => {
    try {
        sucesso((await enviarFavorito({ acao: 'publicos', valor: chave.checked ? '1' : '0' })).mensagem);
    } catch (erro) {
        chave.checked = !chave.checked;
        falhou(erro.message);
    }
}));
