// as ações da lista de membros são links href="#" (os scripts de promover/remover recriam esse markup): não pular para o topo
document.addEventListener('click', e => {
    if (e.target.closest('.membro-acoes a[href="#"]')) e.preventDefault();
});

// filtro por papel (lê as etiquetas de cada linha, então acompanha mudanças feitas na página) + busca por nome em [data-busca]
const PAPEIS = [['todos', 'Todos'], ['dono', 'Donos'], ['adm', 'Adms'], ['usuario', 'Usuários'], ['suspenso', 'Suspensos'], ['banido', 'Banidos']];

document.querySelectorAll('.membros[data-filtro]').forEach(lista => {
    const barra = document.createElement('div');
    barra.className = 'membros-filtro';
    barra.setAttribute('role', 'group');
    barra.setAttribute('aria-label', 'Filtrar por papel');
    barra.innerHTML = PAPEIS.map(([papel, nome]) =>
        `<button type="button" data-papel="${papel}" aria-pressed="${papel === 'todos'}">${nome} <span></span></button>`).join('');
    lista.before(barra);

    let busca = null;
    if (lista.hasAttribute('data-busca')) {
        busca = document.createElement('label');
        busca.className = 'membros-busca';
        const rotulo = lista.querySelector('.membro-info small') ? 'Buscar por nome de usuário ou e-mail' : 'Buscar por nome de usuário'; // e-mail só existe na lista do admin
        busca.innerHTML = `<i class="bi bi-search"></i><input type="search" maxlength="100" placeholder="${rotulo}" aria-label="${rotulo}" autocomplete="off">`;
        barra.before(busca);
        busca = busca.querySelector('input');
        busca.addEventListener('input', () => atualizar());
    }

    let ativo = 'todos';
    const temPapel = (linha, papel) => papel === 'todos' || !!linha.querySelector(`.tag-${papel}`);
    // a linha só tem <small> (e-mail) na lista de administradores do site
    const casaBusca = linha => !busca || [...linha.querySelectorAll('.membro-nome, .membro-info small')].some(el => el.textContent.toLowerCase().includes(busca.value.trim().toLowerCase()));

    function atualizar() {
        const linhas = [...lista.querySelectorAll('.membro')];
        barra.querySelectorAll('button').forEach(botao => {
            const papel = botao.dataset.papel;
            // o admin do site listado sem ser membro não entra na contagem
            const qnt = linhas.filter(l => temPapel(l, papel) && casaBusca(l) && !l.querySelector('.tag-admsite')).length;
            botao.querySelector('span').textContent = qnt;
            botao.hidden = papel !== 'todos' && !linhas.some(l => temPapel(l, papel));
            botao.setAttribute('aria-pressed', papel === ativo);
        });
        linhas.forEach(l => { l.hidden = !(temPapel(l, ativo) && casaBusca(l)); });
    }

    barra.addEventListener('click', e => {
        const botao = e.target.closest('button');
        if (!botao) return;
        ativo = botao.dataset.papel;
        atualizar();
    });
    new MutationObserver(atualizar).observe(lista, { childList: true, subtree: true });
    atualizar();
});
