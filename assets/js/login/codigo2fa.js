// 2ª etapa do login: confirma sozinho no 6º dígito; treme se errar, anima se acertar
(() => {
    const form = document.getElementById('formCodigo');
    const campo = document.getElementById('codigo');
    const botao = form.querySelector('[type="submit"]');
    const erro = document.getElementById('erroCodigo');
    let enviando = false;

    const travar = (sim) => { enviando = sim; campo.readOnly = sim; botao.disabled = sim; };
    const falhar = (mensagem) => {
        erro.textContent = mensagem;
        erro.hidden = false;
        travar(false);
        campo.value = '';
        void campo.offsetWidth; // reinicia a animação a cada erro
        campo.classList.add('erro');
        campo.focus();
    };

    campo.addEventListener('input', () => {
        const digitos = campo.value.replace(/\D/g, '').slice(0, 6); // "123 456" colado do e-mail
        if (digitos !== campo.value) campo.value = digitos;
        campo.classList.remove('erro');
        if (digitos.length === 6) form.requestSubmit();
    });

    form.addEventListener('submit', async e => {
        e.preventDefault();
        if (enviando) return;
        if (campo.value.length !== 6) { // código incompleto não gasta tentativa
            erro.textContent = 'Digite os 6 dígitos.';
            erro.hidden = false;
            return campo.focus();
        }
        const dados = new FormData(form);
        travar(true);
        campo.classList.remove('erro');
        try {
            const resposta = await fetch(form.action, { method: 'POST', headers: { Accept: 'application/json' }, body: dados });
            if (resposta.redirected) return location.assign(resposta.url); // a etapa expirou
            const r = await resposta.json();
            if (!r.success) return falhar(r.mensagem);
            erro.hidden = true;
            campo.classList.add('certo');
            // deixa o campo pulsar em verde e troca o card pelo selo de confirmado
            setTimeout(() => {
                const card = form.closest('.auth-card');
                card.style.minHeight = `${card.offsetHeight}px`; // o card não encolhe na troca
                card.classList.add('codigo-ok');
                card.innerHTML = `<div role="status">
                    <svg viewBox="0 0 52 52" aria-hidden="true"><circle cx="26" cy="26" r="24" pathLength="1"/><path d="M15 27l7.5 7.5L38 19" pathLength="1"/></svg>
                    <h1 class="auth-title">Código confirmado</h1>
                    <p class="auth-sub">Entrando na sua conta…</p>
                </div>`;
            }, 350);
            setTimeout(() => location.replace(r.redirect), 1900);
        } catch {
            falhar('Não foi possível confirmar agora. Tente de novo.');
        }
    });
})();
