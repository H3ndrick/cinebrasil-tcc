// Vidro dos cards com imagem ao fundo: um shader curva a imagem na borda da placa como uma lente (lei de Snell),
// separa as cores, espalha a luz no miolo e acende o contorno. Um só contexto WebGL desenha todos os cards.
// Sem WebGL2 (ou sem acesso à imagem) fica o vidro em CSS da seção "Vidro" do style.css.
(() => {
    const CARDS = '.lista-card[style], .comu-card:not(.comu-criar), .review-card, .pessoa-topo[style]';
    if (matchMedia('(prefers-reduced-transparency: reduce)').matches) return;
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
        vec3 fosco(vec2 q, float r) { // espiral de amostras: borrão redondo, sem os quadrados do mipmap
            float lod = max(0., log2(r / escala * .7));
            vec3 soma = vec3(0.);
            for (int i = 0; i < 18; i++) {
                float a = float(i) * 2.39996;
                soma += textureLod(imagem, uvDe(q + vec2(cos(a), sin(a)) * r * sqrt((float(i) + .5) / 18.)), lod).rgb;
            }
            return soma / 18.;
        }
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
                vec3 raioLuz = refract(vec3(0., 0., -1.), normal, 1. / (1.44 + .07 * float(i)));
                desloca[i] = raioLuz.xy / -raioLuz.z * fundo;
            }
            float r = mix(2., 11., smoothstep(.1, 1., t));
            vec3 v = fosco(p + desloca[1], r);
            if (t < 1.) v = vec3(fosco(p + desloca[0], r).r, v.g, fosco(p + desloca[2], r).b);

            // cor viva, mas o miolo nunca claro demais para o texto
            float lum = dot(v, vec3(.3, .59, .11)), miolo = smoothstep(0., 40., -d);
            v = max(mix(vec3(lum), v, 1.25), 0.);
            v *= mix(min(1., pow(.5 / max(lum, .02), .6)), min(1., pow(.17 / max(lum, .02), .8)), miolo);
            v = mix(v, vec3(.086, .09, .125), .34 * miolo);

            // luz: fio no contorno (forte de frente para a luz, menor do lado oposto), reflexo largo e brilho no toque
            float frente = dot(g, luz);
            float fio = smoothstep(-2.2, -.7, d) * (1. - smoothstep(-.7, .3, d));
            v += fio * (.07 + .8 * pow(max(frente, 0.), 2.) + .5 * pow(max(-frente, 0.), 3.));
            v += pow(u, 3.) * (.2 * pow(max(frente, 0.), 2.) + .1 * pow(max(-frente, 0.), 2.));
            v += .05 * (1. - smoothstep(0., tela.y * .55, p.y));
            v += aperto * .14 * exp(-dot(p - ponto, p - ponto) / 9000.);
            v -= pow(u, 1.5) * .05;

            cor = vec4(v, 1.);
        }`;

    const tela = document.createElement('canvas');
    let gl, u = {};
    const iniciar = () => {
        gl = tela.getContext('webgl2', { antialias: false, depth: false, preserveDrawingBuffer: false });
        if (!gl) return false;
        const programa = gl.createProgram();
        for (const [tipo, fonte] of [[gl.VERTEX_SHADER, VERTICE], [gl.FRAGMENT_SHADER, FRAGMENTO]]) {
            const s = gl.createShader(tipo);
            gl.shaderSource(s, fonte);
            gl.compileShader(s);
            gl.attachShader(programa, s);
        }
        gl.linkProgram(programa);
        if (!gl.getProgramParameter(programa, gl.LINK_STATUS)) { console.warn('vidro:', gl.getProgramInfoLog(programa)); return false; }
        gl.useProgram(programa);
        gl.bindVertexArray(gl.createVertexArray());
        ['tela', 'tamImagem', 'luz', 'ponto', 'dpr', 'foco', 'raio', 'desvio', 'aperto'].forEach(n => { u[n] = gl.getUniformLocation(programa, n); });
        return true;
    };
    if (!iniciar()) return;

    const estados = new Map(); // card -> { canvas, textura, ... }
    const fundoDe = card => {
        const s = card.matches('.comu-card') ? getComputedStyle(card.querySelector('.comu-banner'))
            : card.matches('.review-card') ? getComputedStyle(card) : getComputedStyle(card, '::before');
        return { url: s.backgroundImage.match(/url\("(.+?)"\)/)?.[1], foco: (parseFloat(s.backgroundPositionY) || 0) / 100 };
    };

    const desenhar = e => {
        const caixa = e.card.getBoundingClientRect();
        if (!e.textura || !e.card.clientWidth || caixa.bottom < -40 || caixa.top > innerHeight + 40) return;
        const l = e.card.clientWidth, a = e.card.clientHeight, dpr = Math.min(devicePixelRatio, 2);
        const L = Math.round(l * dpr), A = Math.round(a * dpr);
        if (tela.width < L) tela.width = L;   // só cresce: trocar o tamanho a cada card sairia caro
        if (tela.height < A) tela.height = A;
        if (e.canvas.width !== L || e.canvas.height !== A) Object.assign(e.canvas, { width: L, height: A });
        // a luz gira devagar com a rolagem; o fundo anda um pouco atrás da placa, e é isso que faz a borda "escorrer"
        const y = parado.matches ? .5 : (caixa.top + caixa.height / 2) / innerHeight, giro = -2.2 + (y - .5) * 1.5;
        gl.viewport(0, 0, L, A);
        gl.bindTexture(gl.TEXTURE_2D, e.textura);
        gl.uniform2f(u.tela, l, a);
        gl.uniform2f(u.tamImagem, e.largura, e.altura);
        gl.uniform2f(u.luz, Math.cos(giro), Math.sin(giro));
        gl.uniform2f(u.ponto, e.x, e.y);
        gl.uniform1f(u.dpr, dpr);
        gl.uniform1f(u.foco, e.foco);
        gl.uniform1f(u.raio, e.raio);
        gl.uniform1f(u.desvio, (y - .5) * .3);
        gl.uniform1f(u.aperto, e.aperto);
        gl.drawArrays(gl.TRIANGLES, 0, 3);
        e.ctx.drawImage(tela, 0, tela.height - A, L, A, 0, 0, L, A);
        e.card.classList.add('com-vidro');
    };

    // desenha só quando algo muda: rolagem, toque ou tamanho
    let quadro, tudo = false;
    const passo = () => {
        quadro = 0;
        let mexendo = false;
        estados.forEach(e => {
            const falta = e.alvo - e.aperto, anda = Math.abs(falta) > .004;
            if (anda) { e.aperto = parado.matches ? e.alvo : e.aperto + falta * .16; mexendo = true; }
            if (tudo || anda || e.sujo) { e.sujo = false; desenhar(e); }
        });
        tudo = false;
        if (mexendo) pedir();
    };
    const pedir = todos => { tudo ||= !!todos; quadro ||= requestAnimationFrame(passo); };

    const soltar = e => { if (e.textura) gl.deleteTexture(e.textura); e.textura = null; e.url = null; e.canvas.width = 0; };
    const carregar = e => {
        const { url, foco } = fundoDe(e.card);
        if (url === e.url) return;
        soltar(e);
        e.card.classList.remove('com-vidro');
        if (!url) return;
        Object.assign(e, { url, foco });
        const img = new Image();
        img.crossOrigin = 'anonymous'; // capas do TMDb: o WebGL só lê imagem liberada por CORS
        img.onload = () => {
            if (e.url !== url || gl.isContextLost()) return; // saiu da tela ou trocou de imagem enquanto baixava
            e.textura = gl.createTexture();
            gl.bindTexture(gl.TEXTURE_2D, e.textura);
            gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, img);
            gl.generateMipmap(gl.TEXTURE_2D);
            gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
            gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.MIRRORED_REPEAT);
            gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.MIRRORED_REPEAT);
            e.largura = img.naturalWidth;
            e.altura = img.naturalHeight;
            e.sujo = true;
            pedir();
        };
        // o TMDb só libera quando o pedido traz Origin, e o cache já tem a versão sem isso (a do CSS): endereço próprio, e menor
        img.src = url.replace(/(image\.tmdb\.org\/t\/p\/)(w500|w1280)(\/.+)/, (_, base, t, resto) => base + (t === 'w500' ? 'w342' : 'w780') + resto)
            .replace(/^(https:\/\/image\.tmdb\.org\/[^?]+)$/, '$1?vidro');
    };

    // só os cards perto da tela guardam imagem e desenho
    const vista = new IntersectionObserver(es => es.forEach(({ target, isIntersecting }) => {
        const e = estados.get(target);
        if (e) isIntersecting ? carregar(e) : soltar(e);
    }), { rootMargin: '400px' });
    const tamanho = new ResizeObserver(es => { es.forEach(({ target }) => { const e = estados.get(target); if (e) e.sujo = true; }); pedir(); });

    const ligar = card => {
        if (estados.has(card)) return;
        const canvas = document.createElement('canvas');
        canvas.className = 'vidro';
        canvas.setAttribute('aria-hidden', 'true');
        const e = { card, canvas, ctx: canvas.getContext('2d', { alpha: false }), raio: parseFloat(getComputedStyle(card).borderTopLeftRadius) - 1,
            x: 0, y: 0, aperto: 0, alvo: 0 };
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

    addEventListener('scroll', () => { if (!parado.matches) pedir(true); }, { passive: true, capture: true });
    addEventListener('resize', () => pedir(true));
    addEventListener('pageshow', () => pedir(true));
    // o sistema pode tomar a placa de vídeo (comum no celular ao trocar de app): volta ao CSS e refaz quando ela voltar
    tela.addEventListener('webglcontextlost', ev => { ev.preventDefault(); estados.forEach(e => { e.textura = null; e.url = null; e.card.classList.remove('com-vidro'); }); });
    tela.addEventListener('webglcontextrestored', () => { if (iniciar()) estados.forEach(e => { vista.unobserve(e.card); vista.observe(e.card); }); });
})();
