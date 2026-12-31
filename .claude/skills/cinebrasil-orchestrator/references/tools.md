# Tools registry

Agentes e skills se referem a uma ferramenta pelo **papel**, nunca pelo nome. Se a preferida não estiver disponível, use a alternativa. Revisado nas datas abaixo.

| Role | Preferred tool | Alternative (if unavailable) | Status | Last reviewed | Kind | Source |
|------|----------------|------------------------------|--------|---------------|------|--------|
| issue-tracker | gh CLI (GitHub Issues de H3ndrick/cinebrasil-tcc) | pedir ao usuário para abrir/atualizar a issue no site | active | 2026-12-16 | cli | GitHub CLI (cli.github.com), `gh auth login` |
| php-lint | `C:/xampp/app/php/php.exe -l` | revisão manual da sintaxe | active | 2026-12-16 | cli | XAMPP (PHP 8.2.12), sem instalação |
| php-language-server | php-lsp (Intelephense) | Grep/Read no código | active | 2026-12-16 | plugin+cli | `npm install -g intelephense@1.18.5`; `claude plugin install php-lsp@claude-plugins-official --scope project` (v1.0.0) |
| browser-automation | Playwright MCP (`playwright`) | browser-debug; sem nenhum, descrever a verificação manual | active | 2026-12-16 | mcp | `claude mcp add --scope project playwright -- cmd /c npx -y @playwright/mcp@0.0.87` |
| browser-debug | Chrome DevTools MCP (`chrome-devtools`) | browser-automation | active | 2026-12-16 | mcp | `claude mcp add --scope project chrome-devtools -- cmd /c npx -y chrome-devtools-mcp@1.16.0` |
| database-read | MySQL MCP (`mcp_server_mysql`, read-only) | ler `scripts/banco.sql` e as migrations | pending — o usuário registra com a própria senha | 2026-12-16 | mcp | `claude mcp add --scope local mcp_server_mysql -e MYSQL_HOST=127.0.0.1 -e MYSQL_PORT=3306 -e MYSQL_DB=cinema -e MYSQL_USER=cinebrasil_ro -e MYSQL_PASS=<senha> -- cmd /c npx -y @benborla29/mcp-server-mysql@2.0.9` |
| visual-review-surface | arquivos estáticos (HTML/SVG em `docs/visuais/`) abertos no navegador | revisão no chat ou no PR | active | 2026-12-16 | — | sem instalação |

No Git Bash, rode os `claude mcp add` com `MSYS_NO_PATHCONV=1` na frente, senão `/c` vira `C:/`.
