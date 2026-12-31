// Autocompletar de @ para <textarea data-mencoes> e para o editor (Quill) com data-mencoes-quill.
// Ao escolher, insere "@Nome" e guarda {tipo, id} no <input name="mencoes"> do formulário (o servidor troca
// o nome pelo marcador). Com data-comunidade="ID" só aparecem membros daquela comunidade.
(() => {
    // campo: { antes() → texto até o cursor, trocar(inicio, texto), focar(), ancora (elemento para posicionar a lista) }
    function ligar(campo, comunidade, guardar) {
        const lista = document.createElement('ul');
        lista.className = 'mencoes-lista';
        lista.setAttribute('role', 'listbox');
        lista.hidden = true;
        campo.ancora.append(lista);
        let opcoes = [], marcada = 0, inicio = -1, espera;

        function procurar() {
            const antes = campo.antes();
            const m = antes.match(/(^|\s)@([^@\n]{0,40})$/);
            if (!m) return fechar();
            inicio = antes.length - m[2].length - 1;
            clearTimeout(espera);
            espera = setTimeout(() => buscar(m[2].trim()), 180);
        }
        async function buscar(q) {
            if (!q) { lista.innerHTML = `<li class="mencoes-dica">${comunidade ? 'Digite o nome de um membro' : 'Digite um nome'}</li>`; lista.hidden = false; opcoes = []; return; }
            const r = await (await fetch(`ws/feed/wsFeed.php?acao=mencionar&q=${encodeURIComponent(q)}${comunidade ? `&comunidade=${comunidade}` : ''}`)).json();
            opcoes = r.itens || [];
            marcada = 0;
            lista.innerHTML = opcoes.map((o, i) => `
                <li role="option" data-i="${i}" aria-selected="${i === 0}">
                    ${o.img ? `<img src="${esc(o.img)}" alt="" class="${o.tipo === 'u' ? 'redonda' : ''}">` : '<span class="mencao-icone"><i class="bi bi-collection"></i></span>'}
                    <span><strong>${esc(o.nome)}</strong><small>${esc(o.sub)}</small></span>
                </li>`).join('') || `<li class="mencoes-dica">${comunidade ? 'Nenhum membro com esse nome' : 'Nada encontrado'}</li>`;
            lista.hidden = false;
            campo.posicionar?.(lista);
        }
        function fechar() { lista.hidden = true; opcoes = []; inicio = -1; }
        function escolher(i) {
            const o = opcoes[i];
            if (!o) return;
            const coube = campo.trocar(inicio, `@${o.nome} `) !== false; // false: passaria do maxlength do campo
            if (coube) guardar({ tipo: o.tipo, id: o.id });
            fechar();
            campo.focar();
        }
        const marcar = (i) => {
            marcada = (i + opcoes.length) % opcoes.length;
            lista.querySelectorAll('[role="option"]').forEach((li, j) => li.setAttribute('aria-selected', j === marcada));
        };
        // chamado no keydown (fase de captura, antes do editor tratar Enter/setas)
        const tecla = (e) => {
            if (lista.hidden || !opcoes.length) return;
            if (e.key === 'ArrowDown') marcar(marcada + 1);
            else if (e.key === 'ArrowUp') marcar(marcada - 1);
            else if (e.key === 'Enter' || e.key === 'Tab') escolher(marcada);
            else if (e.key === 'Escape') fechar();
            else return;
            e.preventDefault();
            e.stopImmediatePropagation();
        };
        lista.addEventListener('mousedown', e => {
            const li = e.target.closest('[data-i]');
            if (li) { e.preventDefault(); escolher(Number(li.dataset.i)); }
        });
        return { procurar, fechar, tecla };
    }

    // ---------- textarea ----------
    document.querySelectorAll('textarea[data-mencoes]').forEach(texto => {
        const caixa = document.createElement('div');
        caixa.className = 'mencoes-caixa';
        texto.replaceWith(caixa);
        caixa.append(texto);
        const campoMencoes = texto.form?.querySelector('input[name="mencoes"]');
        const mencoes = campoMencoes ? JSON.parse(campoMencoes.value || '[]') : [];
        const ac = ligar({
            ancora: caixa,
            antes: () => texto.value.slice(0, texto.selectionStart),
            trocar: (inicio, novo) => {
                if (texto.maxLength > 0 && texto.value.length - (texto.selectionStart - inicio) + novo.length > texto.maxLength) return false; // setRangeText ignora o maxlength
                texto.setRangeText(novo, inicio, texto.selectionStart, 'end');
                texto.dispatchEvent(new Event('input'));
            },
            focar: () => texto.focus(),
        }, texto.dataset.comunidade, m => { mencoes.push(m); if (campoMencoes) campoMencoes.value = JSON.stringify(mencoes); });

        texto.addEventListener('input', e => { if (e.isTrusted) ac.procurar(); });
        texto.addEventListener('click', ac.procurar);
        texto.addEventListener('keydown', e => {
            ac.tecla(e); // com a lista aberta, Enter escolhe a pessoa
            // data-enviar-enter: Enter envia, Shift+Enter quebra linha
            if (e.defaultPrevented || e.key !== 'Enter' || e.shiftKey || e.isComposing || !('enviarEnter' in texto.dataset)) return;
            e.preventDefault();
            texto.form?.querySelector('button[type="submit"], button:not([type])')?.click();
        });
        texto.addEventListener('blur', () => setTimeout(ac.fechar, 150));
        texto.form?.addEventListener('reset', () => { mencoes.length = 0; if (campoMencoes) setTimeout(() => campoMencoes.value = '[]'); });
        texto.abrirMencao = () => {
            const pos = texto.selectionStart ?? texto.value.length;
            texto.setRangeText((pos > 0 && !/\s/.test(texto.value[pos - 1]) ? ' ' : '') + '@', pos, pos, 'end');
            texto.focus();
            ac.procurar();
        };
    });

    // ---------- editor da publicação (Quill, criado em editorPost.js como `quill`) ----------
    const editor = document.querySelector('[data-mencoes-quill]');
    if (editor && typeof quill !== 'undefined') {
        const caixa = editor.parentElement;
        const ancora = caixa.parentElement; // a caixa do editor corta o que passa da borda (overflow: hidden)
        ancora.classList.add('mencoes-caixa');
        // o servidor reconhece "@nome" de membros sozinho, então aqui só falta o autocompletar
        const ac = ligar({
            ancora,
            antes: () => { const s = quill.getSelection(); return s ? quill.getText(0, s.index) : ''; },
            trocar: (inicio, novo) => {
                const fim = quill.getSelection(true).index;
                quill.deleteText(inicio, fim - inicio, 'user');
                quill.insertText(inicio, novo, 'user');
                quill.setSelection(inicio + novo.length, 0, 'user');
            },
            focar: () => quill.focus(),
            // logo abaixo do cursor, em coordenadas da âncora
            posicionar: (lista) => {
                const s = quill.getSelection();
                if (!s) return;
                const b = quill.getBounds(s.index), base = ancora.getBoundingClientRect(), ed = editor.getBoundingClientRect();
                lista.style.top = `${ed.top - base.top + b.bottom + 6}px`;
                lista.style.left = `${ed.left - base.left + b.left}px`;
            },
        }, editor.dataset.comunidade, () => {});
        quill.on('text-change', (_, __, fonte) => { if (fonte === 'user') setTimeout(ac.procurar); }); // depois do cursor andar
        caixa.addEventListener('keydown', ac.tecla, true);
        quill.root.addEventListener('blur', () => setTimeout(ac.fechar, 150));
    }
})();
