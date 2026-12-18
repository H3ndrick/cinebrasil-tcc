// editor da publicação (o createPost.js lê o HTML de #editor ao publicar)
const quill = new Quill('#editor', {
    modules: { toolbar: '#toolbar-container' },
    formats: ['bold', 'italic', 'underline', 'strike', 'header', 'blockquote', 'code-block', 'list', 'link'], // só o que a barra oferece: colar imagem não entra
    placeholder: 'Escreva sua publicação...',
    theme: 'snow',
});

// 500 caracteres de texto (sem contar a formatação): o que passar disso é cortado, como no maxlength
const contadorPost = document.getElementById('contadorPost');
quill.on('text-change', () => {
    const sobra = quill.getLength() - 1 - 500;
    if (sobra > 0) quill.deleteText(500, sobra);
    const resta = 500 - (quill.getLength() - 1);
    contadorPost.textContent = resta;
    contadorPost.classList.toggle('perto', resta < 50);
});
