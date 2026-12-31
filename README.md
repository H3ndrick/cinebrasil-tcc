# Cine Brasil

Cine Brasil é uma rede social voltada para o cinema brasileiro. O site reúne um catálogo de filmes nacionais em que os usuários podem avaliar o que assistiram, montar listas, participar de comunidades e conversar entre si.

O projeto foi desenvolvido como Trabalho de Conclusão de Curso. A ideia surgiu da percepção de que os filmes brasileiros têm pouco espaço nas plataformas de cinema mais conhecidas, e de que falta um lugar onde as pessoas possam descobrir essas obras e discutir sobre elas.

Site em produção: https://cinebrasil.gt.tc/

## Imagens

Página inicial:

<img width="1600" height="771" alt="Página inicial" src="https://github.com/user-attachments/assets/23b8198c-c592-49a0-b4de-af7a7d688c70" />

Catálogo de filmes:

<img width="1600" height="770" alt="Catálogo de filmes" src="https://github.com/user-attachments/assets/31ff6f55-ffdc-4176-b3ca-70eec45be92a" />

## Funcionalidades

### Catálogo de filmes

Os filmes aparecem organizados em fileiras por gênero. As informações de cada filme (sinopse, elenco, direção, gêneros e onde assistir) vêm da API do TMDb.

Existe também uma fileira chamada "Para você", que recomenda filmes com base nas notas que o usuário já deu. Se ele dá nota alta a um filme, os gêneros desse filme passam a pesar mais nas recomendações; se dá nota baixa, passam a pesar menos. Os gêneros favoritos escolhidos no cadastro também entram nesse cálculo.

Quando um filme brasileiro não está no catálogo, o usuário pode sugerir que ele seja adicionado. Também é possível reportar um filme com informações erradas.

### Avaliações

Na página de cada filme o usuário dá uma nota de meia a cinco estrelas e pode escrever um comentário. As avaliações dos outros usuários ficam visíveis na mesma página e podem receber votos.

### Listas e watchlist

O usuário pode criar listas de filmes, públicas ou privadas, e salvar listas feitas por outras pessoas. Todo usuário recebe automaticamente uma watchlist, que serve para guardar os filmes que ele quer assistir. Quando ele avalia um filme que estava na watchlist, o filme sai de lá sozinho.

### Feed

Depois do login, a página inicial vira um feed com as publicações de quem o usuário segue, das comunidades de que ele participa e as avaliações recentes dessas pessoas.

As publicações aceitam texto, imagem ou vídeo, e é possível mencionar pessoas, filmes, comunidades e listas usando @. Cada publicação pode receber votos e comentários.

Ao lado do feed aparecem os filmes em alta na semana, sugestões de pessoas para seguir, um filme sorteado da watchlist, um resumo das avaliações do próprio usuário e os filmes que fazem aniversário de lançamento naquela semana.

### Comunidades

Comunidades são grupos de discussão sobre um tema. Podem ser públicas ou privadas; nas privadas, só entra quem tiver o pedido aceito ou receber um convite. O dono da comunidade pode nomear administradores, aprovar pedidos, convidar pessoas e moderar o conteúdo.

Publicações e comentários com palavras proibidas ficam retidos até que um moderador decida se liberam ou excluem.

### Perfil

Cada usuário tem um perfil com foto, banner, bio e gêneros favoritos, e com abas que mostram suas atividades, avaliações, comunidades e listas. Dá para seguir outras pessoas e ver quem segue quem.

A conta pode ser privada. Nesse caso, seguir vira um pedido que o dono aceita ou recusa, e quem não segue vê apenas as informações básicas do perfil.

### Mensagens e notificações

Os usuários podem conversar em particular ou em grupos. A primeira mensagem de alguém chega como uma solicitação, que pode ser aceita ou recusada.

As notificações avisam sobre novos seguidores, pedidos para seguir, menções, movimentações nas comunidades que o usuário modera e sugestões de filmes que foram atendidas.

### Busca

Uma única barra de busca, no topo do site, procura filmes, usuários, listas e comunidades.

### Bloqueio e denúncia

Um usuário pode bloquear outro, o que impede que um siga, veja o conteúdo ou mande mensagens para o outro. Perfis, publicações, comentários e avaliações podem ser denunciados.

### Administração

Os administradores têm uma área própria para:

- gerenciar usuários, podendo torná-los administradores, suspendê-los por três dias ou bani-los;
- analisar denúncias e decidir o que fazer com cada uma;
- liberar ou excluir conteúdo retido;
- responder às sugestões de filmes e manter o catálogo, adicionando, editando ou excluindo filmes.

### Conta e segurança

O cadastro exige a confirmação do e-mail. A senha pode ser recuperada por um link enviado por e-mail, e a verificação em duas etapas é opcional, com um código também enviado por e-mail.

As senhas são guardadas com hash, as consultas ao banco usam prepared statements e os arquivos enviados são verificados antes de serem aceitos. Login, cadastro e envio de mensagens têm limite de tentativas.

### Privacidade

O site tem Termos de Uso e Política de Privacidade de acordo com a LGPD, e o aceite é obrigatório no cadastro. Na página de edição de perfil, o usuário pode baixar todos os seus dados ou excluir a conta.

### Aplicativo

O site pode ser instalado como aplicativo (PWA) no Android, no iPhone e no computador, pela página `app.php`. A interface também foi adaptada para celular, com uma barra de navegação na parte de baixo da tela.

## Tecnologias

- PHP 8, sem frameworks
- MySQL / MariaDB
- HTML, CSS e JavaScript
- Bootstrap 5 e Bootstrap Icons
- Quill, para o editor de texto das comunidades
- API do TMDb, para os dados dos filmes
- Brevo (SMTP), para o envio de e-mails

## Estrutura do projeto

```
cinebrasil-tcc/
├── *.php        páginas do site
├── ws/          endpoints em JSON usados pelo JavaScript, separados por área
├── includes/    funções compartilhadas, cabeçalho e rodapé
├── config/      conexão com o banco, e-mail e chaves de API
├── assets/      CSS, JavaScript e imagens
├── scripts/     script SQL do banco, dados de exemplo e testes
├── docs/        CI/CD e system design, etapa por etapa
├── uploads/     arquivos enviados pelos usuários
└── storage/     cache do TMDb, logs e e-mails de teste
```

## CI/CD e system design

O projeto também serve para estudar CI/CD, Docker, cache, busca, Kafka e Kubernetes. Cada etapa está explicada em [docs/](docs/README.md).

## Como rodar o projeto

1. Clone o repositório:

   ```
   git clone https://github.com/H3ndrick/cinebrasil-tcc.git
   ```

2. Coloque a pasta dentro de `htdocs` do XAMPP (ou da pasta equivalente no WAMP) e inicie o Apache e o MySQL.

3. Prepare o banco:
   - instalação nova: importe `scripts/banco.sql` no MySQL. Ele apaga e recria o banco `cinema` do zero;
   - banco que já existe: não importe o `banco.sql`. Rode os arquivos de `scripts/migrations` que ainda faltam; a `004_push.sql` cria a tabela das notificações (selecione o banco antes de rodar).

4. Copie `config/env.example.php` para `config/env.php` e preencha:
   - `DB_*`: dados de conexão com o banco (no XAMPP, usuário `root` sem senha);
   - `APP_URL`: endereço do site, usado nos links dos e-mails, por exemplo `http://localhost/cinebrasil-tcc`;
   - `SMTP_*`: credenciais do Brevo para o envio de e-mails;
   - `TMDB_API_KEY`: chave da API do TMDb;
   - `GOOGLE_CLIENT_ID` (opcional): ID do cliente OAuth do Google para "Continuar com o Google" no login e no cadastro; vazio = o botão não aparece.
     Teste sempre com o Client ID real antes de publicar: nos testes locais só a validação do servidor foi exercitada (certificado injetado). No Google Cloud Console, cadastre em "Origens JavaScript autorizadas" `http://localhost` e o endereço de produção (sem caminho); URI de redirecionamento não é usado. Com o Client ID configurado, as páginas do Google enviam `Referrer-Policy: strict-origin-when-cross-origin` (`includes/google.php`). Não use `no-referrer`, e se um dia usar `Cross-Origin-Opener-Policy`, mantenha `same-origin-allow-popups`.

   O arquivo `config/env.php` não vai para o Git. Sem SMTP configurado, os e-mails são gravados em `storage/mail.log`, o que basta para testar localmente.

5. Para as notificações no aparelho, gere as chaves uma vez com `php scripts/gerar_vapid.php` (no XAMPP, `C:\xampp\php\php.exe`). Elas ficam em `storage/vapid.php`; sem elas, as notificações ficam desligadas.

6. Abra no navegador: http://localhost/cinebrasil-tcc
