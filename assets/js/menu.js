// Ações do menu ⋯ (menuHtml no PHP): compartilhar link ou imagem, reter e excluir. Denunciar fica no denunciar.js.
(() => {
    const CARD = '.feed-item, .feed-comentario, .post-card, .analise-item, .review-card';

    // ---------- compartilhar link ----------
    async function compartilhar(link) {
        const url = new URL(link, location.href).href;
        if (navigator.share) {
            try { return await navigator.share({ title: 'CineBrasil', url }); }
            catch (e) { if (e.name === 'AbortError') return; }
        }
        // sem compartilhamento nativo (ou http fora do localhost, que também não tem clipboard)
        try { await navigator.clipboard.writeText(url); sucesso('Link copiado'); }
        catch { prompt('Copie o link:', url); }
    }

    // ---------- imagem da avaliação (1080x1920, 9:16) ----------
    const carregar = src => new Promise(resolve => {
        const img = new Image(), url = new URL(src, location.href);
        if (url.origin !== location.origin) {
            img.crossOrigin = 'anonymous';
            url.searchParams.set('canvas', '1'); // a cópia já em cache (sem CORS) "sujaria" o canvas
        }
        img.onload = () => resolve(img);
        img.onerror = () => resolve(null); // sem o pôster a imagem sai do mesmo jeito
        img.src = url;
    });

    // quebra em linhas pela largura; o que passar do limite termina em reticências
    function linhas(ctx, texto, largura, maximo) {
        const saida = [];
        for (const paragrafo of texto.split(/\n+/)) {
            let linha = '';
            for (let palavra of paragrafo.split(/\s+/).filter(Boolean)) {
                const junto = linha ? `${linha} ${palavra}` : palavra;
                if (ctx.measureText(junto).width <= largura) { linha = junto; continue; }
                if (linha) saida.push(linha);
                while (ctx.measureText(palavra).width > largura) { // palavra maior que a linha
                    let n = palavra.length - 1;
                    while (n > 1 && ctx.measureText(palavra.slice(0, n)).width > largura) n--;
                    saida.push(palavra.slice(0, n));
                    palavra = palavra.slice(n);
                }
                linha = palavra;
            }
            if (linha) saida.push(linha);
        }
        if (saida.length <= maximo) return saida;
        const cortadas = saida.slice(0, maximo);
        let ultima = cortadas[maximo - 1];
        while (ultima && ctx.measureText(ultima + '…').width > largura) ultima = ultima.slice(0, -1);
        cortadas[maximo - 1] = ultima.trimEnd() + '…';
        return cortadas;
    }

    function estrela(ctx, x, y, raio) {
        ctx.beginPath();
        for (let i = 0; i < 10; i++) {
            const a = Math.PI * i / 5 - Math.PI / 2, r = i % 2 ? raio * .45 : raio;
            ctx.lineTo(x + Math.cos(a) * r, y + Math.sin(a) * r);
        }
        ctx.closePath();
    }

    async function desenharAvaliacao(d) {
        const [capa, logo] = await Promise.all([carregar(d.capa), carregar('assets/img/logo-icone.png')]);
        const L = 1080, A = 1920; // 9:16
        const canvas = Object.assign(document.createElement('canvas'), { width: L, height: A });
        const ctx = canvas.getContext('2d');
        const fonte = getComputedStyle(document.body).fontFamily;
        const escrever = (texto, y, tamanho, peso, cor) => { ctx.font = `${peso} ${tamanho}px ${fonte}`; ctx.fillStyle = cor; ctx.fillText(texto, L / 2, y); };

        // fundo: o próprio pôster desfocado e escurecido
        ctx.fillStyle = '#13141b';
        ctx.fillRect(0, 0, L, A);
        if (capa) {
            ctx.save();
            ctx.filter = 'blur(60px) saturate(1.3)';
            const escala = Math.max((L + 200) / capa.width, (A + 200) / capa.height);
            ctx.drawImage(capa, L / 2 - capa.width * escala / 2, A / 2 - capa.height * escala / 2, capa.width * escala, capa.height * escala);
            ctx.restore();
        }
        const sombra = ctx.createLinearGradient(0, 0, 0, A);
        sombra.addColorStop(0, 'rgba(19, 20, 27, .55)');
        sombra.addColorStop(.5, 'rgba(19, 20, 27, .86)');
        sombra.addColorStop(1, '#13141b');
        ctx.fillStyle = sombra;
        ctx.fillRect(0, 0, L, A);
        const brilho = ctx.createRadialGradient(L / 2, 520, 40, L / 2, 520, 700); // luz azul atrás do pôster
        brilho.addColorStop(0, 'rgba(123, 155, 255, .28)');
        brilho.addColorStop(1, 'rgba(123, 155, 255, 0)');
        ctx.fillStyle = brilho;
        ctx.fillRect(0, 0, L, A);

        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        const texto = d.texto.trim();
        const PX = 315, PY = 120, PL = 450, PA = 675;

        // mede o bloco (pôster até o @usuario) antes de desenhar, para centralizá-lo entre o topo e o rodapé
        ctx.font = `800 68px ${fonte}`;
        const titulo = linhas(ctx, d.imagem, 920, 2);
        const yNota = PY + PA + 85 + titulo.length * 78 + 28;
        const passo = 56, topo = yNota + 130, fim = A - 300; // sobra espaço para o @usuario e o rodapé
        ctx.font = `400 38px ${fonte}`;
        const ls = texto ? linhas(ctx, texto, 840, Math.max(1, Math.floor((fim - topo - 50) / passo))) : [];
        const alt = ls.length * passo + 90;
        const fundo = texto ? topo - 50 + alt : yNota + 70;
        const desce = Math.max(0, Math.round(90 + (A - 190 - 90 - (fundo + 107 - PY)) / 2 - PY));
        ctx.translate(0, desce);

        // pôster
        ctx.save();
        ctx.shadowColor = 'rgba(0, 0, 0, .7)';
        ctx.shadowBlur = 70;
        ctx.shadowOffsetY = 30;
        ctx.fillStyle = '#222430';
        ctx.beginPath();
        ctx.roundRect(PX, PY, PL, PA, 32);
        ctx.fill();
        ctx.restore();
        if (capa) {
            ctx.save();
            ctx.beginPath();
            ctx.roundRect(PX, PY, PL, PA, 32);
            ctx.clip();
            const escala = Math.max(PL / capa.width, PA / capa.height);
            ctx.drawImage(capa, L / 2 - capa.width * escala / 2, PY + PA / 2 - capa.height * escala / 2, capa.width * escala, capa.height * escala);
            ctx.restore();
        }

        ctx.font = `800 68px ${fonte}`;
        let y = PY + PA + 85;
        for (const linha of titulo) { escrever(linha, y, 68, 800, '#fff'); y += 78; }

        // nota: cinco estrelas com preenchimento parcial
        const nota = Number(d.nota);
        y += 28;
        for (let i = 0; i < 5; i++) {
            const x = 300 + i * 78;
            estrela(ctx, x, y, 36);
            ctx.fillStyle = 'rgba(255, 255, 255, .18)';
            ctx.fill();
            ctx.save();
            ctx.beginPath();
            ctx.rect(x - 36, y - 38, 72 * Math.max(0, Math.min(1, nota - i)), 76);
            ctx.clip();
            estrela(ctx, x, y, 36);
            ctx.fillStyle = '#7b9bff';
            ctx.fill();
            ctx.restore();
        }
        ctx.textAlign = 'left';
        ctx.fillStyle = '#fff';
        ctx.font = `800 52px ${fonte}`;
        ctx.fillText(nota.toFixed(1).replace('.', ','), 710, y + 2); // à direita das estrelas
        ctx.textAlign = 'center';
        y += 70;

        if (texto) {
            ctx.fillStyle = 'rgba(255, 255, 255, .07)'; // cartão translúcido atrás da review
            ctx.beginPath();
            ctx.roundRect(70, topo - 50, L - 140, alt, 40);
            ctx.fill();
            ctx.strokeStyle = 'rgba(255, 255, 255, .1)';
            ctx.lineWidth = 2;
            ctx.stroke();
            let yt = topo + 22;
            for (const linha of ls) { escrever(linha, yt, 38, 400, '#e6e7ef'); yt += passo; }
        }

        // só o @usuario embaixo da review
        escrever(`@${d.usuario}`, fundo + 85, 44, 700, '#9db4ff');
        ctx.translate(0, -desce);

        // rodapé: logo e nome do site
        ctx.fillStyle = 'rgba(255, 255, 255, .12)';
        ctx.fillRect(L / 2 - 60, A - 175, 120, 3);
        ctx.font = `800 54px ${fonte}`;
        const largMarca = ctx.measureText('CineBrasil').width + (logo ? 90 : 0);
        ctx.textAlign = 'left';
        if (logo) ctx.drawImage(logo, L / 2 - largMarca / 2, A - 126, 72, 72 * logo.height / logo.width);
        ctx.fillStyle = '#fff';
        ctx.fillText('CineBrasil', L / 2 - largMarca / 2 + (logo ? 90 : 0), A - 90);
        ctx.textAlign = 'center';
        return new Promise((resolve, reject) => canvas.toBlob(b => b ? resolve(b) : reject(), 'image/png'));
    }

    // prévia da imagem: compartilhar direto (celular) ou baixar
    let gerando = false; // um segundo toque enquanto a capa baixa deixaria o fundo escuro do modal preso
    async function compartilharImagem(d) {
        if (gerando) return;
        gerando = true;
        let blob;
        try { blob = await desenharAvaliacao(d); }
        catch { return alert('Não foi possível gerar a imagem agora.'); }
        finally { gerando = false; }
        const nome = `cinebrasil-${d.imagem.normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\W+/g, '-').toLowerCase()}.png`;
        const arquivo = new File([blob], nome, { type: 'image/png' });

        document.getElementById('modalImagem')?.remove();
        document.body.insertAdjacentHTML('beforeend', `
            <div class="modal fade" id="modalImagem" tabindex="-1" aria-labelledby="modalImagemTitulo" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-imagem">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalImagemTitulo">Compartilhar imagem</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                        </div>
                        <div class="modal-body"><img alt="Imagem da avaliação" class="imagem-avaliacao"></div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-light" data-link hidden><i class="bi bi-link-45deg"></i> Link</button>
                            <a class="btn btn-outline-light" data-baixar><i class="bi bi-download"></i> Baixar</a>
                            <button type="button" class="btn btn-primary" data-enviar hidden><i class="bi bi-share"></i> Compartilhar</button>
                        </div>
                    </div>
                </div>
            </div>`);
        const modal = document.getElementById('modalImagem');
        const url = URL.createObjectURL(blob);
        modal.querySelector('img').src = url;
        Object.assign(modal.querySelector('[data-baixar]'), { href: url, download: nome });
        // o botão "Compartilhar" da avaliação no filme não tem menu ⋯ ao lado: o link vai junto aqui
        const link = modal.querySelector('[data-link]');
        if (d.link) { link.hidden = false; link.dataset.compartilhar = d.link; }
        const enviar = modal.querySelector('[data-enviar]');
        enviar.hidden = !navigator.canShare?.({ files: [arquivo] });
        enviar.onclick = () => navigator.share({ files: [arquivo] }).catch(() => {});
        modal.addEventListener('hidden.bs.modal', () => { URL.revokeObjectURL(url); modal.remove(); });
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }

    // ---------- reter e excluir ----------
    const post = async (url, campos) => {
        const dados = new FormData();
        Object.entries(campos).forEach(([k, v]) => dados.append(k, v));
        const r = await (await fetch(url, { method: 'POST', body: dados })).json();
        if (!r.sucess && !r.success) throw new Error(r.mensagem);
        return r;
    };

    const ACOES = {
        excluir: {
            feed: d => ['ws/feed/wsFeed.php', { acao: 'excluir', id: d.id }, 'Excluir este post?', 'Não dá para desfazer.'],
            comentario: d => ['ws/feed/wsFeed.php', { acao: 'excluirComentario', id: d.id }, 'Excluir este comentário?', 'Não dá para desfazer.'],
            post: (d, card) => ['ws/comunidade/wsDeletePost.php', { idPost: d.id },
                ...(card.matches('.analise-item') ? ['Excluir este comentário?', 'Não dá para desfazer.'] : ['Excluir esta publicação?', 'Os comentários também são apagados. Não dá para desfazer.'])],
            analise: d => ['ws/filme/wsDeleteAnalise.php', { idFilme: d.id, idUsuario: d.autor }, 'Excluir sua avaliação?', 'A nota e o comentário serão removidos. Não dá para desfazer.'],
        },
        reter: {
            post: d => ['ws/comunidade/wsReterPost.php', { idPost: d.id }],
            analise: d => ['ws/filme/wsReterAvaliacao.php', { idFilme: d.id, idUsuario: d.autor }],
        },
    };

    async function executar(botao, acao) {
        const card = botao.closest(CARD);
        const [url, campos, titulo, texto] = ACOES[acao][botao.dataset[acao]](botao.dataset, card);
        const ok = await confirmar(acao === 'excluir'
            ? { titulo, texto, botao: 'Excluir', icone: 'bi-trash3', tipo: 'perigo' }
            : { titulo: 'Reter para análise?', texto: 'O conteúdo sai da página até a moderação liberar.', botao: 'Reter', icone: 'bi-eye-slash', tipo: 'aviso' });
        if (!ok) return;

        let r;
        try { r = await post(url, campos); }
        catch (e) { return alert(e.message || 'Não foi possível fazer isso agora.'); }

        // o item era a própria página: sai dela
        if (card?.matches('.post-completo')) return location.assign(`comunidade.php?id=${document.getElementById('idComunidadeInput').value}`);
        if (card?.matches('.feed-item') && document.getElementById('feedComentar')) return location.assign('index.php');
        if (card?.matches('.review-card')) return location.replace(`perfil.php?id=${botao.dataset.autor}&categoria=avaliacoes`); // o reload voltaria para a primeira aba
        // cards de lista somem; o resto (comentário de comunidade, página do filme, perfil) recarrega para acertar os totais
        if (!card?.matches('.feed-item, .feed-comentario, .post-card')) return location.reload();
        card.dispatchEvent(new Event('removido', { bubbles: true }));
        card.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 180 }).onfinish = () => card.remove();
    }

    document.addEventListener('click', e => {
        const botao = e.target.closest('[data-compartilhar], [data-imagem], [data-excluir], [data-reter]');
        if (!botao) return;
        const d = botao.dataset;
        if (d.compartilhar) compartilhar(d.compartilhar);
        else if (d.imagem) compartilharImagem(d);
        else executar(botao, d.excluir ? 'excluir' : 'reter');
    });
})();
