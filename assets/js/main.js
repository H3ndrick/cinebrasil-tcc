// abas com scroll lateral (perfil e modal de seguidores): as seções ficam lado a lado num trilho,
// a listra acompanha a posição do scroll e a janela acompanha a altura da seção visível.
// As abas (.categoria-perfil do nav) e as seções do trilho seguem a mesma ordem.
function abasDeslizantes(nav, janela) {
  const tabs = [...nav.querySelectorAll('.categoria-perfil')];
  const secoes = [...janela.querySelector('.perfil-trilho').children];
  const indicador = nav.querySelector('.tabs-indicador');
  const altura = new ResizeObserver(([e]) => { janela.style.height = e.target.offsetHeight + 'px'; });
  let atual = -1;

  const passo = () => secoes[1].offsetLeft - secoes[0].offsetLeft; // largura da seção + espaço entre elas
  const moverIndicador = (p) => {
    const a = tabs[Math.floor(p)], b = tabs[Math.ceil(p)];
    if (!a || !b) return;
    const t = p - Math.floor(p);
    indicador.style.width = a.offsetWidth + (b.offsetWidth - a.offsetWidth) * t + 'px';
    indicador.style.transform = `translateX(${a.offsetLeft + (b.offsetLeft - a.offsetLeft) * t}px)`;
  };
  const ativar = (i) => {
    if (i === atual) return;
    atual = i;
    secoes.forEach((s, j) => { s.inert = j !== i; });
    tabs[i].hidden = false; // aba escondida (Favoritos) aparece ao ser aberta, até por arrasto
    tabs.forEach((l, j) => l.classList.toggle('ativa', j === i));
    altura.disconnect();
    altura.observe(secoes[i]);
  };
  // vai direto, sem animação (abertura da página/modal e redimensionamento)
  const pular = (i) => {
    ativar(i);
    janela.scrollLeft = i * passo();
    moverIndicador(i);
  };

  janela.addEventListener('scroll', () => {
    if (!passo()) return; // escondido (modal fechado)
    const p = janela.scrollLeft / passo();
    moverIndicador(p);
    ativar(Math.round(p));
  }, { passive: true });

  // anima o scroll à mão: com as animações do Windows desligadas o Chrome ignora behavior: 'smooth' e pula
  let animacao = 0;
  const irPara = (i) => {
    cancelAnimationFrame(animacao);
    const de = janela.scrollLeft, para = i * passo(), t0 = performance.now(), duracao = 320;
    janela.classList.add('sem-snap'); // com snap ligado cada quadro seria puxado de volta
    const quadro = (t) => {
      const k = Math.min((t - t0) / duracao, 1);
      const suave = k < .5 ? 4 * k ** 3 : 1 - (-2 * k + 2) ** 3 / 2; // ease-in-out
      janela.scrollLeft = de + (para - de) * suave;
      if (k < 1) animacao = requestAnimationFrame(quadro);
      else janela.classList.remove('sem-snap');
    };
    animacao = requestAnimationFrame(quadro);
  };
  tabs.forEach((l, i) => l.addEventListener('click', () => irPara(i)));

  // arrastar com o mouse (toque e trackpad já rolam sozinhos); o snap fica desligado durante o arrasto
  let arrasto = null, bloquearClique = false;
  janela.addEventListener('dragstart', e => e.preventDefault()); // imagens/links arrastáveis cancelariam o arrasto
  janela.addEventListener('pointerdown', e => {
    if (e.pointerType === 'mouse' && e.button === 0) arrasto = { x: e.clientX, inicio: janela.scrollLeft, movido: false };
  });
  addEventListener('pointermove', e => {
    if (!arrasto) return;
    const dx = e.clientX - arrasto.x;
    if (!arrasto.movido && Math.abs(dx) < 8) return; // abaixo disso é clique
    arrasto.movido = true;
    cancelAnimationFrame(animacao);
    janela.classList.add('arrastando', 'sem-snap');
    janela.scrollLeft = arrasto.inicio - dx;
  });
  addEventListener('pointerup', () => {
    if (!arrasto?.movido) { arrasto = null; return; }
    const base = Math.round(arrasto.inicio / passo()), p = janela.scrollLeft / passo();
    arrasto = null;
    bloquearClique = true; // o clique que vem logo após soltar não abre o card embaixo do mouse
    setTimeout(() => { bloquearClique = false; });
    janela.classList.remove('arrastando');
    // arrastou mais de 15% da largura: vai para a vizinha
    const alvo = Math.abs(p - base) > .15 ? base + Math.sign(p - base) : base;
    irPara(Math.max(0, Math.min(secoes.length - 1, alvo)));
  });
  janela.addEventListener('click', e => { if (bloquearClique) { e.preventDefault(); e.stopPropagation(); } }, true);
  addEventListener('resize', () => { if (passo()) pular(atual); });

  return { pular, ir: irPara };
}

const janelaPerfil = document.getElementById('janelaPerfil');
if (janelaPerfil) {
  const abasPerfil = abasDeslizantes(document.getElementById('abasPerfil'), janelaPerfil);
  abasPerfil.pular(+janelaPerfil.dataset.aba || 0);
  // "Favoritos" só entra no nav quando o menu ⋯ a abre
  document.querySelectorAll('[data-abrir-aba]').forEach(b => b.addEventListener('click', () => {
    const aba = document.getElementById(b.dataset.abrirAba);
    aba.hidden = false;
    abasPerfil.ir([...document.querySelectorAll('#abasPerfil .categoria-perfil')].indexOf(aba));
  }));
}

// modal de seguidores/seguindo: só mede depois de visível; abre na aba do botão clicado
const modalConexoes = document.getElementById('modalConexoes');
if (modalConexoes) {
  const conexoes = abasDeslizantes(document.getElementById('abasConexoes'), document.getElementById('janelaConexoes'));
  modalConexoes.addEventListener('shown.bs.modal', e => conexoes.pular(+(e.relatedTarget?.dataset.aba ?? modalConexoes.dataset.aba)));
}

function goTo(url){
  window.location = url;
}