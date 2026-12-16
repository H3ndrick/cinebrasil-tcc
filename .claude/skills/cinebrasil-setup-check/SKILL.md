---
name: cinebrasil-setup-check
description: "Verifica se esta máquina tem as ferramentas de que o harness do CineBrasil precisa — plugins, skills, servidores MCP, CLIs e variáveis do registro de ferramentas — e explica como adicionar o que falta. Use em 'confere meu ambiente', 'meu ambiente está pronto?', 'configurar esta máquina', 'por que a ferramenta X não está disponível', depois de clonar o projeto, ou quando uma skill do harness acusar ferramenta faltando. Só leitura: não instala nada sem aprovação."
model: inherit
effort: low
---

# Verificação de ambiente do CineBrasil

O harness nomeia suas ferramentas por papel em `.claude/skills/cinebrasil-orchestrator/references/tools.md`. Esta skill verifica cada uma na máquina atual. Ela não muda nada.

## Passo 1 — Prefira a verificação completa

Se a skill `agentic-harness:harness-doctor` estiver disponível nesta sessão **e** o plugin agentic-harness instalado for 0.10.0 ou mais novo, invoque-a com o caminho do registro acima e pare aqui. Se não estiver (ou se o script dela não rodar neste sistema — ele não roda no Git Bash do Windows), siga com a verificação abaixo.

## Passo 2 — Verificação inline

Leia `tools.md`. Para cada linha, verifique a ferramenta **preferida** e depois a **alternativa**, pela coluna `Kind`:

| Kind | Como verificar (só leitura) |
|---|---|
| `cli` | `command -v <cmd>` funciona (o PHP do XAMPP fica em `C:/xampp/app/php/php.exe`, fora do PATH — teste o arquivo) |
| `skill` | existe `<nome>/SKILL.md` em `.claude/skills/`, `~/.claude/skills/` ou `~/.agents/skills/` |
| `plugin` | o plugin aparece instalado e habilitado em `claude plugin list` |
| `mcp` | o nome aparece em `.mcp.json`, `claude mcp get <nome>` ou `/mcp` — `claude mcp list` inicia todos os servidores e pode demorar; avise antes |
| `env` | a variável existe — teste só a presença, **nunca mostre o valor** |
| `remote` | conector do claude.ai — peça ao usuário para confirmar em `/mcp` |

Um kind com `+` precisa de todas as partes.

## Passo 3 — Relatório

| Papel | Ferramenta | Status | Próximo passo |
|---|---|---|---|

Status: **ok**, **missing**, **disabled**, **broken** (link ou caminho de instalação que não existe mais) ou **unconfirmed** (remoto, ou verificação que não pôde rodar). Quando a preferida falta mas a alternativa está ok, diga que o harness continua funcionando com a alternativa.

## Passo 4 — Ajudar com o que falta

Para cada lacuna, mostre o `Source` da linha (comando fixado) e o que ele muda. Não execute: instalar é uma mudança do harness. Ofereça aplicar as instalações pelo harness setup, que pede aprovação comando a comando e mostra a procedência antes. Credenciais ficam com o usuário — nomeie a variável ou o login, nunca peça o segredo. No Git Bash, `claude mcp add` precisa de `MSYS_NO_PATHCONV=1` na frente.

Para a verificação mais completa, o plugin agentic-harness traz o `harness-doctor`: `claude plugin marketplace add MrBogomips/agentic-harness` e depois `claude plugin install agentic-harness@mrbogomips-harness`. É opcional — a verificação acima já é completa.
