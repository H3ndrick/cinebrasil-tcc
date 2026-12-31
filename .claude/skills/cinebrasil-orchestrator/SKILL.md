---
name: cinebrasil-orchestrator
description: "Ponto de entrada de todo trabalho no repositório CineBrasil — invoque antes de responder a qualquer pedido sobre este projeto. Coordena os agentes cinebrasil-dev e cinebrasil-revisor para entregar features e correções ligadas a issues do GitHub. Use para: implementar, corrigir bug, criar endpoint, nova tela, mudar o banco, migration, revisar mudança, pegar a próxima issue, abrir issue. Também para follow-ups: refazer, rodar de novo, atualizar, ajustar, complementar, melhorar o resultado anterior, 'só a revisão de novo', 'corrige o que o revisor apontou', e pedidos do dia a dia sobre filmes, listas, feed, comunidades, chat, perfil e administração. Encaminha pedidos de mockup/diagrama para cinebrasil-visuals e 'confere meu ambiente' para cinebrasil-setup-check."
model: inherit
---

# Orquestrador do CineBrasil

Coordena os agentes do CineBrasil para entregar uma mudança no working tree que resolve uma issue do GitHub, revisada nos dois lados de cada contrato (JS ↔ endpoint ↔ PHP ↔ SQL) e sem falha de segurança conhecida. A entrega está boa quando o revisor aprova e a issue registra o que foi feito.

## Execution mode: subagent

Spawn each member with the Agent tool, `subagent_type` = its agent file name. Start members whose inputs are ready in a single message with `run_in_background: true`, and collect their return values. Anything large goes through the member's output file, not the return value.

## Team

| Member | Agent file | Skills | Output |
|--------|------------|--------|--------|
| cinebrasil-dev | `.claude/agents/cinebrasil-dev.md` | cinebrasil-convencoes | working tree + `_agents_workspace/02_dev_resumo.md` |
| cinebrasil-revisor | `.claude/agents/cinebrasil-revisor.md` | cinebrasil-convencoes | `_agents_workspace/03_revisor_parecer.md` |

Ferramentas por papel: `references/tools.md`.

## Phase 0: intake & triage (sempre primeiro; esta skill é a entrada do repositório)

Esta skill roda em todo prompt, então faça a triagem antes:
- Trivial, conversa, pergunta sobre o código ou fora do CineBrasil: responda direto (ou faça a ação pequena e óbvia) e pare. Não crie agentes nem workspace.
- Pedido de mockup, diagrama ou "mostra como ficaria": encaminhe para `cinebrasil-visuals`.
- "Confere meu ambiente", "por que a ferramenta X não funciona", "configurar esta máquina": encaminhe para `cinebrasil-setup-check`.
- Trabalho de código no CineBrasil: faça a checagem de contexto e siga.

Checagem de contexto:
- `_agents_workspace/` ausente → execução inicial.
- Presente, e o pedido muda parte do resultado anterior (ex.: "corrige o que o revisor apontou") → reexecução parcial: chame só o membro afetado, passe o caminho da saída anterior dele e sobrescreva só essa saída.
- Presente, e o pedido traz trabalho novo → mova o workspace antigo para `_agents_workspace/archive/{YYYYMMDD_HHMMSS}/` e rode como inicial.

Issue (GitHub Issues via `gh`, acesso automático):
- Procure uma issue pronta que corresponda ao pedido: `gh issue list --state open --json number,title,labels,assignees`. Se o usuário citou um número, use `gh issue view <n>`. Se uma corresponder, assuma-a (`gh issue edit <n> --add-assignee @me`) e carregue o número durante toda a execução.
- Se o trabalho é novo, crie a issue antes (`gh issue create --title "<título>" --body "<o pedido do usuário>"`), para que o GitHub seja dono do estado desde o início. Depois siga com o número.
- Se o `gh` falhar (sem rede ou sem login), diga ao usuário o que registrar e espere a confirmação dele.

## Phases

| Phase | Owner | Reads | Writes | Done when |
|-------|-------|-------|--------|-----------|
| 1 prepare | orchestrator | pedido, issue (in loco) | `_agents_workspace/00_input/pedido.md` (cabeçalho `issue: #<n>`) | escopo e arquivos/contratos afetados declarados |
| 2 implementar | cinebrasil-dev | `00_input/` | working tree, `02_dev_resumo.md` | `php -l` passa e o resumo existe |
| 3 revisar | cinebrasil-revisor | `02_dev_resumo.md`, `git diff` | `03_revisor_parecer.md` | todo arquivo do diff lido com seu par |
| 4 corrigir (se preciso) | cinebrasil-dev | `03_revisor_parecer.md` | working tree, `02_dev_resumo.md` | achados bloqueantes resolvidos; volte à fase 3 uma vez |
| 5 integrar | orchestrator | todas as saídas | comentário na issue | relatório ao usuário e issue atualizada |

Planeje o trabalho de cada fase a partir deste contrato. Faça no máximo **um** ciclo corrigir → revisar; se ainda houver bloqueantes, leve-os ao usuário.

Referencie a issue pelo número; não copie o conteúdo dela para `_agents_workspace/` e não mantenha arquivo de status próprio — o GitHub é o único dono do estado.

## Integrar / finalizar

- A entrega fica no working tree, **sem commit**: commit, push e PR são decisões do usuário.
- Atualize a issue: `gh issue comment <n> --body "<resumo: arquivos alterados, veredito do revisor, o que ficou de fora>"`. Feche (`gh issue close <n> --comment "..."`) só depois que o usuário confirmar o commit ou pedir para fechar. Nunca apague issues nem reescreva o texto escrito por pessoas.
- Mantenha `_agents_workspace/`; nunca apague trabalho intermediário. Informe ao usuário o que foi produzido, onde, e o que ficou de fora e por quê.

## Failure policy

- Um membro falha: tente de novo uma vez, depois siga sem o resultado e registre a lacuna.
- A maioria falha: avise o usuário e confirme se continua.
- Dev e revisor discordam: registre as duas posições com as fontes no relatório; não apague nenhuma.
- `gh` indisponível: siga com o trabalho e entregue ao usuário o texto do comentário para colar na issue.

## Test scenarios

- **Normal:** "corrige a exclusão de lista que não atualiza a tela" → issue criada → dev altera `assets/js/lista/...` e `ws/lista/wsDeleteLista.php` → revisor confere `idLista`/`sucess` dos dois lados → aprovado → comentário na issue.
- **Erro:** o revisor encontra SQL injection na fase 3 → fase 4 corrige → a segunda revisão ainda acha um problema → o orquestrador para, relata ao usuário os dois pareceres e não fecha a issue.
