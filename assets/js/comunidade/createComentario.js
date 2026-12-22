// baseUrl vem do main.js, carregado antes nesta página

const campoComentario = document.getElementById('comentario');
const contadorComentario = document.getElementById('comentarioContador');
campoComentario.addEventListener('input', () => {
    const resta = 500 - campoComentario.value.length;
    contadorComentario.textContent = resta;
    contadorComentario.classList.toggle('perto', resta < 50);
});

document.getElementById('btnCriarPublicacao').addEventListener('click', (e) => {
    e.preventDefault();
    
    criarComentario();
});

function criarComentario(){
    let form = document.getElementById('formComentario');
    let formData = new FormData(form);

    fetch(`${baseUrl}comunidade/wsCreateComentario.php`, {
        'method' : 'POST',
        'keepalive' : true, // sair da página logo depois de enviar não cancela
        'body' : formData
    }).then(response => {
        if(!response.ok){
            throw new Error('Não foi possível criar a publicação.');
        }
        return response.json();
    })
    .then(data => {
        //window.location.reload();
        if(data.sucess == false){
            document.getElementById('comentarioError').textContent = data.mensagem;
        } else{
            history.replaceState(null, '', location.pathname + location.search + '#containerPost-' + data.idComentario);
            history.scrollRestoration = 'manual'; // senão o navegador volta à rolagem antiga e o comentário novo fica fora da tela
            window.location.reload();
        }
        return;
    }).catch(error => {
        return;
    });
}