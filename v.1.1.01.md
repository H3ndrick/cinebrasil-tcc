# CineBrasil — v.1.1.01

Rede social de cinema brasileiro: catálogo de filmes nacionais, avaliações, listas, comunidades, feed e mensagens.

- **Produção:** https://cinebrasil.gt.tc
- **Aplicativo móvel:** https://cinebrasil.gt.tc/app.php
- **Termos de Uso e Política de Privacidade:** https://cinebrasil.gt.tc/termos.php

Versão: **v.1.1.01** (dezembro de 2026). A lista do que mudou desde a v.1.0 está em [Histórico de versões](#histórico-de-versões).

## Funcionalidades

**Página inicial**
- Sem login: apresentação do site.
- Com login: feed. No topo, um filme em destaque troca sozinho a cada 5 segundos, com a imagem ocupando o fundo da página.

**Feed**
- Posts de até 500 caracteres, com uma imagem (até 5 MB) ou um vídeo MP4/WebM (até 25 MB). Enter publica e Shift+Enter quebra a linha.
- Menções com `@` para pessoas, filmes, comunidades e listas, com sugestões enquanto se digita. O primeiro filme mencionado aparece no post como um cartão com a capa.
- Upvote e downvote, comentários (cada post tem uma página própria) e "Carregar mais" de 25 em 25.
- A linha do tempo junta posts de quem você segue, publicações das suas comunidades e avaliações de quem você segue.
- Lateral, que rola junto com o feed:

| Bloco | O que mostra |
|---|---|
| Em alta | Três rankings: filmes mais mencionados na semana, mais avaliados e com maior nota média (mínimo de 2 avaliações) |
| Quem seguir | Pessoas seguidas por quem você segue |
| Que tal hoje? | Um filme sorteado da sua watchlist |
| Seu cinema | Suas avaliações, nota média, gênero favorito e saldo de votos |
| Nesta semana na história | Filmes do catálogo que fazem aniversário de lançamento |
| Falta algum filme? | Formulário para sugerir um filme aos administradores |

**Filmes**
- Catálogo em fileiras por gênero, em carrossel com rolagem infinita. Os dados vêm do TMDb.
- Fileira **Para você**, calculada a partir das notas do usuário: um filme com nota alta aumenta o peso dos gêneros dele, e um com nota baixa diminui. Os gêneros favoritos escolhidos no cadastro ou no perfil também contam.
- Página do filme: sinopse, gêneros, direção, elenco, onde assistir, avaliações de outros usuários, botão de watchlist e "Adicionar à lista".
- Avaliação de 0,5 a 5 estrelas, com texto opcional que aceita menções.
- "Reportar problema", com motivos fixos: dados errados, imagem errada, não é brasileiro, duplicado, conteúdo impróprio ou outro.

**Listas**
- Listas públicas ou privadas. A lista privada só aparece para o dono.
- Os filmes ficam na ordem em que foram adicionados. O dono remove um filme pelo X sobre o pôster, com confirmação.
- Listas de outras pessoas podem ser salvas.
- Cada usuário tem uma **watchlist** criada automaticamente, com o nome "Watchlist de {usuário}". Ela não pode ser renomeada, editada nem excluída, e pode ser deixada privada. Avaliar um filme tira esse filme da watchlist.

**Comunidades**
- Comunidades públicas ou privadas. Na privada, a entrada é por pedido aprovado ou por convite, e só membros veem as publicações.
- Publicações com editor de texto (negrito, listas, links etc.), comentários, respostas e votos. Menções aceitam apenas membros da comunidade.
- Gerenciamento em quatro abas: Membros (papéis de dono e admin), Pedidos, Convidar (busca de pessoas enquanto se digita) e Retidos.
- Conteúdo com palavras proibidas fica retido até um moderador liberar ou excluir.

**Perfil**
- Banner escolhido entre 9 opções, foto, bio e gêneros favoritos.
- Abas Atividade, Avaliações, Comunidades e Listas, com troca deslizante. A aba Atividade só aparece quando há posts no feed.
- Seguidores e Seguindo abrem num modal com cartões e botão de seguir. Também é possível remover um seguidor.
- **Conta privada:** seguir vira um pedido, aceito ou recusado pelo dono. Quem não segue vê apenas nome, foto, bio e números. Avaliações, listas, posts e comentários da conta ficam escondidos em todo o site, inclusive dentro de comunidades públicas.
- Menu "⋯": Editar perfil, Pedidos para seguir, Bloqueados e Sair no próprio perfil; Remover seguidor, Denunciar e Bloquear no perfil de outra pessoa.

**Bloqueio e denúncia**
- Bloquear desfaz o seguir nos dois sentidos e impede seguir, conversar e ver o conteúdo de quem bloqueou. O perfil de quem bloqueou você mostra uma tela própria, só com as opções de bloquear e denunciar.
- Perfis, posts, comentários e avaliações podem ser denunciados, com motivos fixos.

**Mensagens**
- Conversas privadas e grupos. A primeira mensagem chega como solicitação, e quem recebe pode aceitar, recusar, denunciar ou bloquear.
- Quem é convidado para um grupo só vê o histórico depois de aceitar.
- As mensagens se atualizam a cada 3 segundos.

**Notificações**
- Sino ao lado das mensagens, com as 30 notificações mais recentes: novos seguidores, pedidos para seguir (com Aceitar e Recusar), menções, entradas e pedidos em comunidades que você modera, e sugestões de filme atendidas.
- Clicar numa menção leva direto ao comentário, que aparece destacado.

**Busca**
- Uma busca no topo, com abas para filmes, usuários, listas e comunidades.

**Administração** (menu de escudo, com o número de pendências)

| Página | Função |
|---|---|
| Usuários | Busca por nome, tornar ou remover admin, suspender por 3 dias, banir e reativar |
| Denúncias | Abas Usuários, Comentários e Avaliações, com visão por data ou agrupada por usuário (ordenada por número de denúncias). Ações: OK, excluir o conteúdo, suspender e banir |
| Comentários retidos | Publicações, comentários e avaliações retidos, com liberar ou excluir |
| Sugestões e catálogo | Sugestões dos usuários; adicionar filme pelo TMDb ou à mão; reportes de filmes com OK, editar ou excluir |

- Suspensão e banimento encerram todas as sessões da conta na hora e mostram o motivo na tentativa de login. O conteúdo da conta continua no site.
- Admins podem editar e excluir qualquer filme. Um filme excluído não volta pela importação do TMDb.
- A conta oficial tem selo de verificado. Admins têm um contorno azul na foto e podem usar o banner exclusivo "CineBrasil".
- A privacidade vale também para admins: eles moderam pelas páginas de denúncias e retidos, não pelo acesso a perfis e comunidades privados.

**Conta e segurança**
- Confirmação de e-mail, recuperação de senha por link (válido por 60 minutos) e verificação em duas etapas opcional, com código enviado por e-mail.
- Trocar a senha estando logado exige e-mail confirmado.
- Senhas com hash, sessão em cookie `HttpOnly` e `SameSite=Lax`, e todas as alterações feitas por POST.
- Consultas ao banco com parâmetros (prepared statements).
- Uploads aceitos só depois de verificar o conteúdo real do arquivo, gravados com nome aleatório numa pasta onde o servidor não executa scripts.
- O HTML das publicações passa por uma lista fixa de tags e atributos permitidos.
- Limite de tentativas no login, no cadastro, no 2FA, na recuperação de senha e no envio de mensagens (30 por minuto e 15 conversas novas por hora).
- Cabeçalhos contra clickjacking e contra o navegador adivinhar o tipo de arquivo.

**Privacidade (LGPD)**
- Termos de Uso e Política de Privacidade, com aceite obrigatório no cadastro. A versão aceita fica registrada.
- Em Editar perfil, o usuário pode baixar todos os seus dados (JSON) e excluir a conta.

**Interface**
- No celular: barra de navegação inferior e menu ☰ com busca, notificações, mensagens e perfil; textos e botões um pouco maiores.
- Login e cadastro com painel de pôsteres em movimento. O cadastro inclui foto, gêneros favoritos e aceite dos termos.
- Aplicativo instalável (PWA) para Android, iPhone e computador, em `app.php`.

## Tecnologia

- PHP 8 e MySQL/MariaDB, sem frameworks.
- Bootstrap 5.3, Bootstrap Icons, Quill 2 (editor das comunidades) e JavaScript sem etapa de build.
- Dados de filmes: API do TMDb, com cache em `storage/`.
- E-mail transacional: Brevo (SMTP). Hospedagem: InfinityFree.

## Estrutura

| Caminho | Conteúdo |
|---|---|
| `*.php` (raiz) | Páginas do site |
| `ws/` | Endpoints JSON usados pelo front-end, separados por área (chat, comunidade, feed, filme, lista, usuario, login) |
| `includes/` | Funções compartilhadas (`functions.php`), conta e segurança (`conta.php`), cabeçalho e rodapé |
| `config/` | Banco, e-mail e chaves (`env.php`, fora do Git) |
| `assets/` | CSS, JavaScript, imagens e banners |
| `scripts/` | `banco.sql` (estrutura e dados) e `popular_exemplos.php` (dados de exemplo) |
| `uploads/` | Arquivos enviados pelos usuários |
| `storage/` | Cache do TMDb, limite de tentativas, logs e e-mails de teste |

## Ambiente local (XAMPP)

1. Inicie o Apache e o MySQL pelo `xampp-control.exe`.
2. Importe `scripts/banco.sql`. **Ele apaga e recria o banco `cinema`.**
3. Copie `config/env.example.php` para `config/env.php` e preencha:
   - `DB_*`: conexão com o banco (no XAMPP, `root` sem senha);
   - `APP_URL`: endereço usado nos links dos e-mails, por exemplo `http://localhost/cinebrasil-tcc`;
   - `SMTP_*`: credenciais do Brevo;
   - `TMDB_API_KEY`: chave da API do TMDb.
4. Opcional: `C:\xampp\app\php\php.exe scripts\popular_exemplos.php` cria denúncias, conteúdo retido, conversas e posts de exemplo. O script roda uma vez só.
5. Acesse http://localhost/cinebrasil-tcc

Sem SMTP configurado, os e-mails são gravados em `storage/mail.log`.

## Publicação

1. Faça backup do banco de produção. As alterações da v.1.1.01 estão no fim de `scripts/banco.sql`; rode no phpMyAdmin só os blocos ainda não aplicados, sem o `DROP DATABASE` do início.
2. Envie os arquivos por FTP, exceto `config/env.php`, `scripts/`, `storage/` e os arquivos `.md`. O `config/env.php` de produção fica só no servidor.
3. Ao alterar o texto dos termos (`termos.php`), atualize `TERMOS_VERSAO` em `includes/conta.php`.

## Histórico de versões

### v.1.1.01 — dezembro de 2026

**Novo**
- Feed com posts, mídia, menções, votos, comentários e lateral com Em alta, Quem seguir, Que tal hoje?, Seu cinema, Nesta semana na história e sugestão de filmes.
- Mensagens privadas e em grupo, com solicitação de contato.
- Notificações.
- Busca unificada de filmes, usuários, listas e comunidades.
- Catálogo por gênero em carrossel e fileira "Para você" com recomendação pelas notas.
- Contas, listas, watchlist e comunidades privadas; pedidos para seguir e para entrar.
- Bloqueio, denúncia de perfis e de conteúdo, e página de denúncias para admins.
- Suspensão de 3 dias e banimento de contas.
- Sugestões de filmes, reporte de filmes e gestão do catálogo (adicionar pelo TMDb ou à mão, editar, excluir).
- Watchlist como lista fixa do usuário.
- Remover seguidor, selo de conta oficial, destaque de admins e banner exclusivo.

**Alterado**
- Comentários retidos de publicações e de avaliações reunidos numa só página.
- Perfil com abas deslizantes, banner escolhível e avaliações mais compactas.
- Gerenciamento de comunidade dividido em abas.
- Navbar sem o nome na logo; sair da conta passou para o menu do perfil.
- Login e cadastro redesenhados; cadastro mais compacto.
- Celular: menu ☰, barra inferior e tamanhos maiores.
- Textos de ajuda redundantes removidos.

**Segurança**
- Privacidade aplicada também a comentários e publicações de contas privadas dentro de comunidades públicas.
- Admins deixaram de ver conteúdo privado.
- Chat: limite de envio, convidados de grupo sem acesso ao histórico antes de aceitar e contas banidas fora da lista de contatos.
- Menção a uma lista privada não mostra mais o título dela a outras pessoas.

**Correções**
- Imagens de banner e de fundo que não carregavam quando o arquivo era local.
- Campo de arquivo que deixava a página do cadastro mais larga que a tela.
- Animações (abas, carrossel, troca de tópicos) que não rodavam com as animações do Windows desligadas.

### v.1.0

Primeira versão do TCC: catálogo de filmes brasileiros, avaliações, listas, comunidades, perfis e cadastro com confirmação de e-mail.
