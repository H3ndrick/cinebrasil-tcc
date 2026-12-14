// card de confirmação do site (substitui o confirm() do navegador). Uso: if (await confirmar({...})) { ... }
// tipo: 'perigo' (vermelho), 'sucesso' (verde), 'primario' (azul) ou 'aviso' (âmbar)
function confirmar({ titulo, texto = '', botao = 'Confirmar', icone = 'bi-question-lg', tipo = 'primario' }) {
    let modal = document.getElementById('modalConfirmar');
    if (!modal) {
        document.body.insertAdjacentHTML('beforeend', `
            <div class="modal fade" id="modalConfirmar" tabindex="-1" aria-labelledby="modalConfirmarTitulo" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-confirmar">
                    <div class="modal-content">
                        <div class="modal-body excluir-corpo">
                            <span class="excluir-icone"><i class="bi"></i></span>
                            <h5 id="modalConfirmarTitulo"></h5>
                            <p></p>
                        </div>
                        <div class="modal-footer excluir-rodape">
                            <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                            <button type="button" class="btn" data-confirmar>Confirmar</button>
                        </div>
                    </div>
                </div>
            </div>`);
        modal = document.getElementById('modalConfirmar');
    }

    // textContent: títulos podem trazer nomes de usuário
    modal.querySelector('h5').textContent = titulo;
    modal.querySelector('.excluir-corpo p').textContent = texto;
    modal.querySelector('.excluir-icone i').className = `bi ${icone}`;
    modal.querySelector('.excluir-icone').dataset.tipo = tipo;
    const ok = modal.querySelector('[data-confirmar]');
    ok.textContent = botao;
    ok.className = `btn ${{ perigo: 'btn-danger', sucesso: 'btn-success', aviso: 'btn-warning', primario: 'btn-primary' }[tipo]}`;

    const instancia = bootstrap.Modal.getOrCreateInstance(modal);
    return new Promise(resolve => {
        let confirmado = false;
        ok.onclick = () => { confirmado = true; instancia.hide(); };
        modal.addEventListener('hidden.bs.modal', () => resolve(confirmado), { once: true });
        instancia.show();
    });
}
