# CineBrasil

## Harness: cinebrasil

**Goal:** entregar features e correções do CineBrasil ligadas a issues do GitHub, implementadas e revisadas nos dois lados de cada contrato (JS ↔ endpoint ws/ ↔ PHP ↔ SQL).

**Issue tracking:** GitHub Issues (H3ndrick/cinebrasil-tcc, via `gh`) — o orquestrador pega trabalho pronto com `gh issue list --state open`, cria a issue com `gh issue create` quando o trabalho é novo e registra o resultado com `gh issue comment` (fecha com `gh issue close` só com a confirmação do usuário).

**Entry point — vale para todo prompt neste repositório:** invoque a skill `cinebrasil-orchestrator` antes de responder a qualquer pedido: trabalho novo, follow-up, reexecução, pergunta ou mudança num resultado anterior. Ela é a entrada única, para que um só lugar responda pelo trabalho no CineBrasil e pelo seu histórico. Para pedidos pequenos ela é barata: responde direto o que é trivial ou fora do projeto e só aciona o time quando o trabalho pede.

**Change history:**
| Date | Change | Target | Reason |
|------|--------|--------|--------|
| 2026-12-16 | Initial setup | All | — |
