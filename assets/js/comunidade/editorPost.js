// editor da publicação (o createPost.js lê o HTML de #editor ao publicar)
const quill = new Quill('#editor', {
    modules: { toolbar: '#toolbar-container' },
    placeholder: 'Escreva sua publicação...',
    theme: 'snow',
});
