---
name: cinebrasil-visuals
description: "Produz e revisa os visuais do CineBrasil — mockups de tela, diagramas do banco (banco.sql) e de fluxo página → endpoint ws/ → tabela — com a stack visual escolhida pelo projeto, e itera com o usuário. Use quando o pedido for um artefato visual do CineBrasil ('desenha um diagrama', 'faz um mockup da tela', 'mostra como ficaria', 'visualiza o fluxo'), quando uma fase do harness gera algo que uma pessoa deve revisar visualmente, ou para revisar um visual feito antes ('atualiza o diagrama', 'muda o mockup'). Não serve para mostrar texto, logs ou código, nem para escolher ou instalar ferramentas visuais — isso é o harness setup."
model: inherit
---

# Visuais do CineBrasil

Os visuais deste projeto passam por uma superfície de revisão, sem geradores extras, escolhidos em 2026-12-16. Procure as ferramentas **pelo papel** em `.claude/skills/cinebrasil-orchestrator/references/tools.md`; se a preferida não estiver disponível, use a alternativa registrada e avise.

Stack atual (informativo — `tools.md` é a fonte):
- Superfície de revisão: arquivos estáticos (HTML/SVG) abertos no navegador — alternativa: revisão no chat ou no PR
- Geradores: nenhum
- Fonte de estilo: pedido do usuário → CSS do próprio site (`assets/css/`) → padrão da ferramenta

## Quando um visual vale a pena aqui

- Mockup clicável em HTML antes de mudar a UI de uma tela.
- Diagrama do banco a partir de `scripts/banco.sql` (ou só das tabelas afetadas) antes de uma migration.
- Diagrama de fluxo página → JS → endpoint `ws/` → tabela antes de uma mudança grande.

Pule o visual quando: for correção de bug em endpoint, ajuste pequeno de texto ou CSS, ou um diagrama que ninguém vai manter atualizado.

### Padrões e ferramentas do próprio usuário

Nenhum ainda — adicione os seus aqui.

## Como trabalhar

1. **Escolha o padrão** nas listas acima; se o pedido não se encaixa em nenhum, pergunte se um visual é mesmo desejado.
2. **Use a ferramenta pela orientação dela.** Para arquivos estáticos não há ferramenta: escreva HTML/SVG autocontido.
3. **Estilo, nesta ordem:** o que o usuário pedir → o visual do site (cores e fontes de `assets/css/`) → padrão da ferramenta. Diga qual usou. Não use: fundo creme ou off-white, palavras em itálico nos títulos, rótulos de seção numerados 01/02/03, rótulos em monospace, botões em formato de pílula — a menos que o CSS do site use.
4. **Escreva a saída em** `docs/visuais/`. Assets referenciados por outros documentos vão em `docs/visuais/assets/`.
5. **Ciclo de revisão:** gerar → o usuário abre no navegador e comenta → revisar → repetir até o usuário encerrar.
6. **Imagens** entram embutidas no HTML, não soltas.

## Políticas

- **Compartilhamento.** Nunca publique um visual fora desta máquina (link, upload, host público) sem o consentimento do usuário **para aquela página**. Antes, confira se não há segredo, credencial, host interno ou dado de usuário, e mostre o destino.
- **Custo.** Geração paga não é usada.
- **Privacidade.** Nunca coloque código, segredo ou dado de usuário em prompt para serviço externo de imagem sem aprovação.
- **Ferramenta indisponível.** Se nem a preferida nem a alternativa estiverem disponíveis, avise, gere um SVG ou HTML estático em `docs/visuais/` e sugira rodar `cinebrasil-setup-check`.
