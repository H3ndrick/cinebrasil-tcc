document.addEventListener('click', async e => {
    const botao = e.target.closest('#btnSair');
    if (!botao) return;
    if (!await confirmar({ titulo: 'Sair da comunidade?', texto: 'Para voltar a publicar, você precisa entrar de novo.', botao: 'Sair', icone: 'bi-box-arrow-right', tipo: 'perigo' })) return;
    acaoComunidade('wsSairComunidade', botao, 'Você saiu da comunidade'); // entrarComunidade.js
});
