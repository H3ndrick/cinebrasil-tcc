// Vidro dos cards com imagem ao fundo: um shader curva a imagem na borda da placa como uma lente (lei de Snell),
// separa as cores e acende o contorno; o fosco e o tom são iguais na placa toda. Um só contexto WebGL desenha todos os cards.
// Sem WebGL2 (ou sem acesso à imagem) fica o vidro em CSS da seção "Vidro" do style.css.
(() => {
    const CARDS = '.lista-card[style], .comu-card:not(.comu-criar), .review-card, .pessoa-topo[style]';
    const parado = matchMedia('(prefers-reduced-motion: reduce)');

    const VERTICE = `#version 300 es
        void main() { gl_Position = vec4(vec2(gl_VertexID & 1, gl_VertexID >> 1) * 4. - 1., 0., 1.); }`;
    // medidas em px de CSS, y para baixo
    const FRAGMENTO = `#version 300 es
        precision highp float;
        uniform sampler2D imagem;
        uniform vec2 tela, tamImagem, luz, ponto;
        uniform float dpr, foco, raio, desvio, aperto;
        out vec4 cor;

        float escala;
        vec2 uvDe(vec2 q) { // object-fit: cover, com folga para a imagem andar atrás do vidro
            vec2 visivel = tela / (tamImagem * escala);
            return q / tela * visivel + (1. - visivel) * vec2(.5, clamp(foco + desvio, 0., 1.));
        }
        vec3 fosco(vec2 q) { return texture(imagem, uvDe(q)).rgb; } // a imagem já chega desfocada (ASSAR)
        float caixa(vec2 p, vec2 meio, float r) { vec2 q = abs(p) - meio + r; return length(max(q, 0.)) + min(max(q.x, q.y), 0.) - r; }

        void main() {
            vec2 p = vec2(gl_FragCoord.x / dpr, tela.y - gl_FragCoord.y / dpr), c = p - tela * .5, meio = tela * .5;
            escala = max(tela.x / tamImagem.x, tela.y / tamImagem.y) * (1.14 + .05 * aperto);
            float d = caixa(c, meio, raio);

            // direção da borda mais próxima e perfil da lente: beirada arredondada, miolo plano
            vec2 g = normalize(vec2(caixa(c + vec2(.5, 0.), meio, raio) - caixa(c - vec2(.5, 0.), meio, raio),
                                    caixa(c + vec2(0., .5), meio, raio) - caixa(c - vec2(0., .5), meio, raio)) + 1e-5);
            float largura = 25. + 4. * aperto, t = clamp(-d / largura, 0., 1.), u = 1. - t;
            float altura = pow(max(1. - u * u * u * u, 1e-4), .25);
            float inclina = min(u * u * u / pow(altura, 3.), 6.);
            vec3 normal = normalize(vec3(g * inclina, 1.));
            float fundo = largura * (altura + 1.5);
            vec2 desloca[3];
            for (int i = 0; i < 3; i++) { // cada cor entorta um pouco diferente
                vec3 raioLuz = refract(vec3(0., 0., -1.), normal, 1. / (1.42 + .035 * float(i)));
                desloca[i] = raioLuz.xy / -raioLuz.z * fundo;
            }
            vec3 v = fosco(p + desloca[1]);
            if (t < 1.) v = vec3(fosco(p + desloca[0]).r, v.g, fosco(p + desloca[2]).b);

            // cor contida; só o que é claro demais para texto branco escurece, igual em toda a placa
            float lum = dot(v, vec3(.3, .59, .11));
            v = mix(vec3(lum), v, .6);
            v *= .86 * min(1., pow(.3 / max(lum, .02), .8));

            // luz: fio no contorno (forte de frente para a luz, menor do lado oposto), reflexo largo e brilho no toque
            float frente = dot(g, luz);
            float fio = smoothstep(-2.2, -.7, d) * (1. - smoothstep(-.7, .3, d));
            v += fio * (.05 + .34 * pow(max(frente, 0.), 2.) + .18 * pow(max(-frente, 0.), 3.));
            v += pow(u, 3.) * (.08 * pow(max(frente, 0.), 2.) + .04 * pow(max(-frente, 0.), 2.));
            v += .05 * (1. - smoothstep(0., tela.y * .55, p.y));
            v += aperto * .02 * exp(-dot(p - ponto, p - ponto) / 9000.);

            cor = vec4(v, 1.);
        }`;

    // o desfoque é igual na placa toda: é calculado uma vez por imagem, numa cópia pequena, e a rolagem só lê o resultado
    const ASSAR = `#version 300 es
        precision highp float;
        uniform sampler2D imagem;
        uniform vec2 tamanho, raioUv;
        uniform float lod;
        out vec4 cor;
        void main() {
            vec2 uv = gl_FragCoord.xy / tamanho;
            vec3 soma = vec3(0.);
            for (int i = 0; i < 40; i++) { // espiral de amostras: borrão redondo, sem os quadrados do mipmap
                float a = float(i) * 2.39996;
                soma += textureLod(imagem, uv + vec2(cos(a), sin(a)) * raioUv * sqrt((float(i) + .5) / 40.), lod).rgb;
            }
            cor = vec4(soma / 40., 1.);
        }`;
    const DESFOQUE = 12; // px de CSS

    const tela = document.createElement('canvas');
    let gl, placa, forno, quadroForno;
    const programa = (fragmento, nomes) => {
        const p = gl.createProgram(), u = {};
        for (const [tipo, fonte] of [[gl.VERTEX_SHADER, VERTICE], [gl.FRAGMENT_SHADER, fragmento]]) {
            const s = gl.createShader(tipo);
            gl.shaderSource(s, fonte);
            gl.compileShader(s);
            gl.attachShader(p, s);
        }
        gl.linkProgram(p);
        if (!gl.getProgramParameter(p, gl.LINK_STATUS)) { console.warn('vidro:', gl.getProgramInfoLog(p)); return null; }
        nomes.forEach(n => { u[n] = gl.getUniformLocation(p, n); });
        return { p, u };
    };
    const iniciar = () => {
        gl = tela.getContext('webgl2', { antialias: false, depth: false });
        if (!gl) return false;
        placa = programa(FRAGMENTO, ['tela', 'tamImagem', 'luz', 'ponto', 'dpr', 'foco', 'raio', 'desvio', 'aperto']);
        forno = programa(ASSAR, ['tamanho', 'raioUv', 'lod']);
        if (!placa || !forno) return false;
        gl.bindVertexArray(gl.createVertexArray());
        quadroForno = gl.createFramebuffer();
        return true;
    };

    const estados = new Map(); // card -> { canvas, textura, ... }
    const fundoDe = card => {
        const css = card.matches('.comu-card') ? card.querySelector('.comu-banner')?.style.backgroundImage
            : card.style.backgroundImage || card.style.getPropertyValue('--capa') || card.style.getPropertyValue('--foto');
        const url = css?.match(/url\(\s*["']?(.+?)["']?\s*\)/)?.[1];
        return url && new URL(url, document.baseURI).href;
    };

    const novaTextura = filtro => {
        const t = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, t);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, filtro);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.MIRRORED_REPEAT);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.MIRRORED_REPEAT);
        return t;
    };
    const escalaDe = e => Math.max(e.l / e.img.naturalWidth, e.a / e.img.naturalHeight) * 1.14;
    const assar = e => {
        const { img } = e, escala = escalaDe(e), maior = Math.max(img.naturalWidth, img.naturalHeight);
        let fonte = img;
        if (maior > 1280) { // foto enviada enorme: passa do limite de algumas placas de vídeo e gasta memória à toa
            fonte = document.createElement('canvas');
            fonte.width = Math.max(1, Math.round(img.naturalWidth * 1280 / maior));
            fonte.height = Math.max(1, Math.round(img.naturalHeight * 1280 / maior));
            fonte.getContext('2d').drawImage(img, 0, 0, fonte.width, fonte.height);
        }
        const L = Math.max(32, Math.min(640, Math.round(img.naturalWidth * escala / 2.5))), A = Math.max(32, Math.min(640, Math.round(img.naturalHeight * escala / 2.5)));
        const crua = novaTextura(gl.LINEAR_MIPMAP_LINEAR);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, fonte);
        gl.generateMipmap(gl.TEXTURE_2D);
        if (e.textura) gl.deleteTexture(e.textura);
        e.textura = novaTextura(gl.LINEAR);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, L, A, 0, gl.RGBA, gl.UNSIGNED_BYTE, null);
        gl.bindFramebuffer(gl.FRAMEBUFFER, quadroForno);
        gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, e.textura, 0);
        gl.useProgram(forno.p);
        gl.bindTexture(gl.TEXTURE_2D, crua);
        gl.viewport(0, 0, L, A);
        gl.uniform2f(forno.u.tamanho, L, A);
        gl.uniform2f(forno.u.raioUv, DESFOQUE / (escala * img.naturalWidth), DESFOQUE / (escala * img.naturalHeight));
        gl.uniform1f(forno.u.lod, Math.max(0, Math.log2(DESFOQUE / (escala * img.naturalWidth) * fonte.width * .4)));
        gl.drawArrays(gl.TRIANGLES, 0, 3);
        gl.bindFramebuffer(gl.FRAMEBUFFER, null);
        gl.deleteTexture(crua);
        e.assada = escala;
    };

    const desenhar = (e, caixa) => {
        const { l, a, img } = e, { u } = placa, dpr = Math.min(devicePixelRatio, 1.5); // o fundo é desfocado: acima disso só gasta
        const L = Math.round(l * dpr), A = Math.round(a * dpr);
        if (tela.width < L) tela.width = L;   // só cresce: trocar o tamanho a cada card sairia caro
        if (tela.height < A) tela.height = A;
        if (e.canvas.width !== L || e.canvas.height !== A) Object.assign(e.canvas, { width: L, height: A });
        // a luz gira devagar com a rolagem; o fundo anda um pouco atrás da placa, e é isso que faz a borda "escorrer"
        const y = parado.matches ? .5 : (caixa.top + caixa.height / 2) / innerHeight, giro = -2.2 + (y - .5) * 1.5;
        gl.useProgram(placa.p);
        gl.viewport(0, 0, L, A);
        gl.bindTexture(gl.TEXTURE_2D, e.textura);
        gl.uniform2f(u.tela, l, a);
        gl.uniform2f(u.tamImagem, img.naturalWidth, img.naturalHeight);
        gl.uniform2f(u.luz, Math.cos(giro), Math.sin(giro));
        gl.uniform2f(u.ponto, e.x, e.y);
        gl.uniform1f(u.dpr, dpr);
        gl.uniform1f(u.foco, e.foco);
        gl.uniform1f(u.raio, e.raio);
        gl.uniform1f(u.desvio, (y - .5) * .3);
        gl.uniform1f(u.aperto, e.aperto);
        gl.drawArrays(gl.TRIANGLES, 0, 3);
        e.ctx.drawImage(tela, 0, tela.height - A, L, A, 0, 0, L, A);
        if (!e.feito) { e.feito = true; e.card.classList.add('com-vidro'); }
    };

    // desenha só quando algo muda: rolagem, toque ou tamanho
    let quadro, tudo = false;
    const passo = () => {
        quadro = 0;
        let mexendo = false;
        const fila = [];
        let assou = false;
        estados.forEach(e => {
            const falta = e.alvo - e.aperto, anda = Math.abs(falta) > .004;
            if (anda) { e.aperto = parado.matches ? e.alvo : e.aperto + falta * .16; mexendo = true; }
            if (tudo || anda || e.sujo) fila.push(e);
        });
        // mede todos antes de desenhar: alternar medida e desenho faria o navegador recalcular a página a cada card
        fila.filter(e => e.img && e.l && e.a && !gl.isContextLost()).map(e => [e, e.card.getBoundingClientRect()]).forEach(([e, caixa]) => {
            if (caixa.bottom < 0 || caixa.top > innerHeight) { e.sujo = true; return; } // desenha quando aparecer
            if (!e.textura || Math.abs(escalaDe(e) / e.assada - 1) > .15) {
                if (assou) { e.sujo = mexendo = true; return; } // um preparo por quadro
                assar(e);
                assou = true;
            }
            e.sujo = false;
            desenhar(e, caixa);
        });
        tudo = false;
        if (mexendo) pedir();
    };
    const pedir = todos => { tudo ||= !!todos; quadro ||= requestAnimationFrame(passo); };

    const semVidro = e => { e.feito = false; e.card.classList.remove('com-vidro'); };
    const soltar = e => { if (e.textura) gl.deleteTexture(e.textura); e.textura = null; e.img = null; e.url = null; e.canvas.width = 0; };
    const carregar = e => {
        const url = fundoDe(e.card);
        if (url && url === e.url) return;
        soltar(e);
        semVidro(e);
        e.card.classList.toggle('vidro-css', !url);
        if (!url) return;
        e.url = url;
        const img = new Image(), pedido = e.pedido = {};
        // o fundo é todo desfocado: basta a versão pequena do TMDb. Ele só libera a leitura quando o pedido traz Origin,
        // e o cache pode ter a versão sem isso: endereço próprio (?vidro)
        const tmdb = url.match(/^(https:\/\/image\.tmdb\.org\/t\/p\/)(w\d+|original)(\/[^?]+)$/);
        if (tmdb) img.crossOrigin = 'anonymous';
        const chegou = () => {
            if (e.pedido !== pedido || e.url !== url) return; // saiu da tela ou trocou de imagem enquanto baixava
            if (gl.isContextLost()) { e.url = null; return; }
            e.img = img;
            e.sujo = true;
            pedir();
        };
        img.src = tmdb ? tmdb[1] + (e.card.matches('.comu-card, .review-card') ? 'w300' : e.card.matches('.pessoa-topo') ? 'w342' : 'w185') + tmdb[3] + '?vidro' : url;
        // decode(): a imagem é aberta fora da linha principal, sem travar a rolagem
        img.decode().then(chegou, () => { if (e.pedido === pedido && e.url === url) e.card.classList.add('vidro-css'); });
    };

    // só os cards perto da tela guardam imagem e desenho
    const vista = new IntersectionObserver(es => es.forEach(({ target, isIntersecting }) => {
        const e = estados.get(target);
        if (e) isIntersecting ? carregar(e) : soltar(e);
    }), { rootMargin: '400px' });
    const tamanho = new ResizeObserver(es => {
        es.forEach(({ target }) => { const e = estados.get(target); if (e) Object.assign(e, { l: target.clientWidth, a: target.clientHeight, sujo: true }); });
        pedir();
    });

    let semSuporte = !document.documentElement.classList.contains('vidro-gl'); // esqueletos.js marca antes de a página aparecer
    const ligar = card => {
        if (estados.has(card) || semSuporte) return;
        if (!gl && !iniciar()) { semSuporte = true; document.documentElement.classList.remove('vidro-gl'); return; } // só cria o contexto em página que tem card
        const canvas = document.createElement('canvas');
        canvas.className = 'vidro';
        canvas.setAttribute('aria-hidden', 'true');
        const e = { card, canvas, ctx: canvas.getContext('2d', { alpha: false }), raio: parseFloat(getComputedStyle(card).borderTopLeftRadius) - 1,
            foco: card.matches('.pessoa-topo') ? .2 : .5, l: card.clientWidth, a: card.clientHeight, x: 0, y: 0, aperto: 0, alvo: 0 };
        estados.set(card, e);
        card.append(canvas);
        const em = ev => { const r = card.getBoundingClientRect(); e.x = ev.clientX - r.left; e.y = ev.clientY - r.top; e.sujo = true; pedir(); };
        const aceso = v => ev => { e.alvo = v; em(ev); };
        card.addEventListener('pointerenter', aceso(1));
        card.addEventListener('pointermove', em, { passive: true });
        card.addEventListener('pointerleave', aceso(0));
        card.addEventListener('pointercancel', aceso(0)); // o dedo começou a rolar a página
        vista.observe(card);
        tamanho.observe(card);
    };
    const procurar = raiz => { if (raiz.matches?.(CARDS)) ligar(raiz); raiz.querySelectorAll?.(CARDS).forEach(ligar); };
    procurar(document);
    new MutationObserver(ms => {
        ms.forEach(m => m.addedNodes.forEach(procurar));
        estados.forEach((e, card) => { if (!card.isConnected) { soltar(e); vista.unobserve(card); tamanho.unobserve(card); estados.delete(card); } });
    }).observe(document.body, { childList: true, subtree: true });
    // criar/editar comunidade: a prévia acompanha o banner escolhido
    const previa = document.getElementById('previewBanner');
    if (previa) new MutationObserver(() => { const e = estados.get(previa.closest('.comu-card')); if (e) carregar(e); }).observe(previa, { attributes: true, attributeFilter: ['style'] });

    addEventListener('scroll', () => { if (estados.size) pedir(!parado.matches); }, { passive: true, capture: true });
    addEventListener('resize', () => pedir(true));
    addEventListener('pageshow', () => pedir(true));
    // o sistema pode tomar a placa de vídeo (comum no celular ao trocar de app): volta ao CSS e refaz quando ela voltar
    tela.addEventListener('webglcontextlost', ev => { ev.preventDefault(); estados.forEach(e => { e.textura = null; e.img = null; e.url = null; semVidro(e); e.card.classList.add('vidro-css'); }); });
    tela.addEventListener('webglcontextrestored', () => { if (iniciar()) estados.forEach(e => { vista.unobserve(e.card); vista.observe(e.card); }); });
})();
