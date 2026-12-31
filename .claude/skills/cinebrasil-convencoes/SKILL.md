---
name: cinebrasil-convencoes
description: "Padrões de código do CineBrasil (PHP puro + mysqli + JS vanilla): como escrever um endpoint em ws/, acessar o banco, escapar saída, autenticar, criar migrations e validar com php -l. Use sempre que for criar ou alterar página PHP, endpoint ws/, função em includes/functions.php, JS em assets/js ou SQL em scripts/ deste repositório, ou ao revisar uma mudança assim."
model: inherit
---

# Convenções do CineBrasil

O projeto não tem framework nem Composer: a consistência vem de seguir os helpers que já existem. Antes de escrever algo novo, procure em `includes/functions.php` — quase tudo (cards, menções, notificações, bloqueio, feed) já tem função.

## Estrutura
- Páginas na raiz (`filme.php`, `lista.php`…) incluem `includes/head.php`, `header.php`, `footer.php`/`fim.php`.
- Endpoints JSON em `ws/<área>/ws<Acao>.php`, chamados por `fetch` a partir de `assets/js/<área>/`.
- Configuração: `config('CHAVE', 'padrão')` lê variável de ambiente > `config/env.php` > padrão. `env.php` não vai para o git.
- Schema completo em `scripts/banco.sql`; mudanças incrementais em `scripts/migrations/NNN_descricao.sql`.

## Endpoint em ws/
Siga o formato de `ws/lista/wsDeleteLista.php`:
1. `include "../../includes/functions.php";`
2. Checar o método (`$_SERVER["REQUEST_METHOD"] == "POST"` para quem muda dados).
3. `$conn = connect();` e `$idUser = exigirLogin($conn);` (ou `exigirAdm`). Endpoints públicos usam `idUsuarioLogado($conn)` e aceitam `null`.
4. Converter a entrada (`(int)($_POST["id"] ?? 0)`) e **checar o dono do recurso** antes de alterar.
5. Responder com `responderJson([...], $status)`, que encerra o script. As chaves de resposta já usadas são `sucess` (grafia legada — mantenha onde o JS a lê), `success` e `mensagem`. Mude uma chave só junto com todo JS que a lê.

## Banco
- Valor vindo do usuário vai **sempre** por prepared statement (`mysqli_prepare` + `mysqli_stmt_bind_param`, ou o helper `chatSql($conn, $sql, $tipos, ...$valores)`). Ainda existe `mysqli_query` legado; não acrescente novos.
- Charset `utf8mb4` já é definido em `connect()`.
- Migration nova: próximo número, só `CREATE TABLE IF NOT EXISTS` / `ADD COLUMN IF NOT EXISTS`, nunca altera nem apaga linhas (produção tem dados reais) e sem `USE`. Atualize também `scripts/banco.sql`.

## Saída e segurança
- Texto do usuário no HTML: `e($valor)`. HTML do editor Quill: `sanitizeHtml($html)`.
- Uploads: `salvarImagemUpload()` / `salvarMidiaFeed()`, que validam o tipo real e geram nome aleatório.
- Login é por cookie `token` (`idUsuarioLogado`); páginas privadas usam `exigirLoginPagina($conn)`.
- Respeite bloqueios (`idsBloqueioMutuo`, `bloqueou`) ao listar conteúdo de outros usuários.

## Validação
- `C:/xampp/app/php/php.exe -l <arquivo>` em todo PHP alterado (o PHP do XAMPP não está no PATH).
- `C:/xampp/app/php/php.exe scripts/testar_site.php` testa o site no ar no banco `cinema_teste` (o CI roda o mesmo em cada PR). A verificação de tela é manual ou pelo papel `browser-automation` do tools.md, em `http://localhost/cinebrasil-tcc/`.
