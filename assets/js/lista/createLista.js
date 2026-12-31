const baseUrl = 'ws/';

document.getElementById('btnCriarLista').addEventListener('click', (e) => {
    e.preventDefault();

    if(validaTitulo(document.getElementById('titulo').value)){
        createLista();
    }
    
});

function validaTitulo(titulo){
    const erroTitulo = document.getElementById('tituloError');
    if(titulo.trim() === ''){
        erroTitulo.textContent = "O título não pode ser vazio";
        return false;
    }

    return true;
}

function createLista(){
    let form = document.getElementById('formCriarLista');
    let formData = new FormData(form);

    fetch(`${baseUrl}lista/wsCreateLista.php`, {
        'method' : 'POST',
        'body' : formData
    }).then(response => {
        if(!response.ok){
            throw new Error('Não foi possível criar a lista.');
        }
        return response.json();
    })
    .then(data => {
        if (!data.sucess) return document.getElementById('tituloError').textContent = data.mensagem;
        sucesso('Lista criada!', () => location.replace(`lista.php?id=${data.idLista}`));
    }).catch(error => {
        return;
    });
}

// filmes escolhidos na aba: pôsteres com título e "remover" + bloco para adicionar mais; os inputs filmes[] vão no FormData
const areaFilmes = document.getElementById('filmesEscolhidos');
const blocoVazio = areaFilmes.innerHTML;

function atualizarQntEscolhidos() {
    const n = areaFilmes.querySelectorAll('.filme-escolhido').length;
    document.getElementById('qntEscolhidos').textContent = n ? `${n} ${n === 1 ? 'filme' : 'filmes'}` : '';
    if (!n) areaFilmes.innerHTML = blocoVazio;
}

document.addEventListener('filmesEscolhidos', e => {
    areaFilmes.replaceChildren();
    e.detail.forEach(f => {
        const item = document.createElement('div');
        item.className = 'filme-escolhido';
        item.innerHTML = '<img alt=""><span></span><button type="button" class="filme-remover"><i class="bi bi-x-lg"></i></button><input type="hidden" name="filmes[]">';
        item.querySelector('img').src = f.capa;
        item.querySelector('span').textContent = f.titulo;
        item.querySelector('button').setAttribute('aria-label', `Remover ${f.titulo}`);
        item.querySelector('input').value = f.id;
        areaFilmes.append(item);
    });
    if (e.detail.length) {
        areaFilmes.insertAdjacentHTML('beforeend', '<button type="button" class="filme-mais" data-bs-toggle="modal" data-bs-target="#modalSeletorFilmes"><i class="bi bi-plus-lg"></i><span>Adicionar</span></button>');
    }
    atualizarQntEscolhidos();
    bootstrap.Modal.getInstance(document.getElementById('modalSeletorFilmes'))?.hide();
});

// remover pela miniatura também desmarca o filme na aba
areaFilmes.addEventListener('click', e => {
    const botao = e.target.closest('.filme-remover');
    if (!botao) return;
    const item = botao.closest('.filme-escolhido');
    document.querySelector(`#modalSeletorFilmes .seletor-filme[data-id="${item.querySelector('input').value}"]`)?.click();
    item.remove();
    atualizarQntEscolhidos();
});
