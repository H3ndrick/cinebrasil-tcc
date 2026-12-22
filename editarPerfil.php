<?php
    include "includes/conta.php";

    $conn = connect();
    $idUsuarioLogado = exigirLoginPagina($conn);
    $usuario = getContaById($conn, $idUsuarioLogado);

    include "includes/head.php";
    include "includes/header.php";
    $scripts = ['assets/js/usuario/updateUsuario.js', 'assets/js/usuario/conta.js', 'assets/js/favoritos.js'];
?>
    <main class="container page-narrow">
        <div class="page-head">
            <div>
                <h1 class="page-eyebrow"><i class="bi bi-gear"></i> Configurações</h1>
            </div>
        </div>

        <ul class="nav conta-abas" role="tablist">
            <li role="presentation"><button type="button" class="nav-link active" data-bs-toggle="tab" data-bs-target="#abaPerfil" role="tab" aria-controls="abaPerfil" aria-selected="true"><i class="bi bi-person"></i> Perfil</button></li>
            <li role="presentation"><button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#abaConta" role="tab" aria-controls="abaConta" aria-selected="false"><i class="bi bi-shield-lock"></i> Conta</button></li>
            <li role="presentation"><button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#abaNotificacoes" role="tab" aria-controls="abaNotificacoes" aria-selected="false"><i class="bi bi-bell"></i> Notificações</button></li>
            <li role="presentation"><button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#abaPrivacidade" role="tab" aria-controls="abaPrivacidade" aria-selected="false"><i class="bi bi-file-earmark-lock"></i> Privacidade</button></li>
        </ul>
        <div class="tab-content">
        <div class="tab-pane fade show active" id="abaPerfil" role="tabpanel">
        <section class="card-soft mb-4">
            <form method="post" enctype="multipart/form-data" id="formEditarPerfil" novalidate>
                <!-- foto: o avatar e o botão abrem o seletor; a prévia aparece na hora -->
                <div class="foto-editar mb-3">
                    <input type="file" name="imgUser" id="foto" class="visually-hidden" accept=".jpeg,.jpg,.png,.webp,.gif">
                    <label class="auth-foto foto-editar-avatar" for="foto" title="Trocar foto">
                        <img src="<?= e($usuario["foto"]) ?>" alt="" id="previewFoto">
                        <span class="auth-foto-icone"><i class="bi bi-camera-fill"></i></span>
                    </label>
                    <div>
                        <strong>Foto de perfil</strong>
                        <span class="text-white-50 small d-block">PNG, JPG, WEBP ou GIF</span>
                        <div class="foto-editar-acoes">
                            <label for="foto" class="btn btn-pilula btn-neutro btn-sm"><i class="bi bi-upload"></i> Trocar foto</label>
                            <button type="button" id="btnCancelarFoto" class="btn btn-pilula btn-sm perigo-suave" hidden><i class="bi bi-x-lg"></i> Desfazer</button>
                        </div>
                        <div class="error" id="fotoError"></div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="username" class="form-label">Nome de usuário</label>
                    <input type="text" name="username" id="username" class="form-control" value="<?= e($usuario["username"]) ?>" maxlength="20">
                    <div class="error" id="usernameError"></div>
                </div>

                <div class="mb-3">
                    <label for="bio" class="form-label">Biografia</label>
                    <textarea name="bio" id="bio" class="form-control" rows="3" maxlength="140"><?= e($usuario["bio"]) ?></textarea>
                    <div class="error" id="bioError"></div>
                </div>

                <fieldset class="mb-3">
                    <legend class="form-label fs-6">Banner do perfil</legend>
                    <div class="banner-opcoes">
                        <?php $opcoesBanner = bannersDisponiveis($usuario["id"]); $bannerAtual = isset($opcoesBanner[$usuario["banner"] ?? '']) ? $usuario["banner"] : 'azul'; ?>
                        <?php foreach ($opcoesBanner as $slug => $nome): ?>
                            <label class="banner-opcao">
                                <input type="radio" name="banner" value="<?= e($slug) ?>"<?= $slug === $bannerAtual ? ' checked' : '' ?>>
                                <img src="<?= e(bannerPerfil($slug, $usuario["id"])) ?>" alt="" loading="lazy">
                                <span><?= e($nome) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" name="privado" id="privado" value="1"<?= $usuario["privado"] ? ' checked' : '' ?>>
                    <label class="form-check-label" for="privado">Conta privada</label>
                    <div class="form-text">Só quem você aceitar vê suas avaliações, listas e atividade.</div>
                </div>

                <fieldset class="mb-3" id="gostos">
                    <legend class="form-label fs-6">Gêneros favoritos</legend>
                    <?= seletorGostosHtml(getGostos($conn, $idUsuarioLogado)) ?>
                </fieldset>

                <div class="error mb-2" id="erroCadastro" role="alert"></div>
                <div class="d-flex gap-2 justify-content-end">
                    <a href="perfil.php" class="btn btn-outline-light">Cancelar</a>
                    <button class="btn btn-primary" id="btnEditar">Salvar perfil</button>
                </div>
            </form>
        </section>

        </div>
        <div class="tab-pane fade" id="abaConta" role="tabpanel">
        <section class="card-soft mb-4">
            <div id="mensagemConta" class="alert d-none" role="status"></div>

            <div class="setting-row">
                <div>
                    <strong>E-mail</strong>
                    <p class="text-white-50 mb-0"><?= e($usuario["email"]) ?>
                        <?php if ($usuario["email_verificado_em"]): ?>
                            <span class="badge text-bg-success ms-1">confirmado</span>
                        <?php else: ?>
                            <span class="badge text-bg-warning ms-1">não confirmado</span>
                        <?php endif; ?>
                    </p>
                </div>
                <?php if (!$usuario["email_verificado_em"]): ?>
                    <button type="button" class="btn btn-outline-light btn-sm" id="btnReenviarConfirmacao">Reenviar confirmação</button>
                <?php endif; ?>
            </div>

            <div class="setting-row">
                <div>
                    <strong>Verificação em duas etapas</strong>
                    <p class="text-white-50 mb-0">A cada login, pedimos um código enviado para o seu e-mail.</p>
                </div>
                <button type="button" class="btn btn-sm <?= $usuario["twofa_email"] ? 'btn-outline-light' : 'btn-primary' ?>" id="btnTwofa" data-ativar="<?= $usuario["twofa_email"] ? '0' : '1' ?>">
                    <?= $usuario["twofa_email"] ? 'Desativar' : 'Ativar' ?>
                </button>
            </div>

            <div class="setting-row">
                <div>
                    <strong>Senha</strong>
                    <p class="text-white-50 mb-0"><?= $usuario["email_verificado_em"] ? 'Para trocar, enviaremos um link para o seu e-mail.' : 'Confirme seu e-mail para poder trocar a senha.' ?></p>
                </div>
                <form method="post" action="esqueciSenha.php">
                    <input type="hidden" name="email" value="<?= e($usuario["email"]) ?>">
                    <button type="submit" class="btn btn-outline-light btn-sm"<?= $usuario["email_verificado_em"] ? '' : ' disabled' ?>>Trocar senha</button>
                </form>
            </div>
        </section>

        </div>
        <div class="tab-pane fade" id="abaPrivacidade" role="tabpanel">
        <section class="card-soft mb-4">
            <p class="text-white-50">Termos aceitos <?= $usuario["termos_aceitos_em"] ? 'em ' . e(date('d/m/Y \à\s H:i', strtotime($usuario["termos_aceitos_em"]))) . ' (versão ' . e($usuario["termos_versao"]) . ')' : 'antes do registro de aceite' ?>. <a href="termos.php">Ler os termos</a></p>

            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch" id="favoritosPublicos" data-favoritos-publicos<?= favoritosPublicos($conn, $idUsuarioLogado) ? ' checked' : '' ?>>
                <label class="form-check-label" for="favoritosPublicos">Mostrar meus favoritos para outras pessoas</label>
                <div class="form-text">Filmes e artistas que você favoritou aparecem na aba Favoritos do seu perfil, para quem pode ver o seu perfil. Desligado por padrão.</div>
            </div>

            <div class="setting-row">
                <div>
                    <strong>Baixar meus dados</strong>
                    <p class="text-white-50 mb-0">Um arquivo JSON com todos os dados da sua conta.</p>
                </div>
                <a href="ws/usuario/wsConta.php?acao=exportar" class="btn btn-outline-light btn-sm" download>Baixar</a>
            </div>

            <?php if ($usuario["id"] != 1): ?>
                <div class="setting-row">
                    <div>
                        <strong class="text-danger">Excluir conta</strong>
                        <p class="text-white-50 mb-0">Apaga sua conta, avaliações, listas, publicações e as comunidades das quais você é dono. Não pode ser desfeito.</p>
                    </div>
                    <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalExcluirConta">Excluir</button>
                </div>
            <?php endif; ?>
        </section>
        </div>
        <div class="tab-pane fade" id="abaNotificacoes" role="tabpanel">
        <section class="card-soft mb-4">
            <?php $prefs = preferenciasNotificacao($conn, $idUsuarioLogado); ?>
            <form id="formNotificacoes">
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" name="ativas" id="notifAtivas" value="1"<?= $prefs["ativas"] ? ' checked' : '' ?>>
                    <label class="form-check-label" for="notifAtivas">Receber notificações</label>
                    <div class="form-text">Ligadas por padrão. Desligadas, nada chega no sino nem no celular.</div>
                </div>
                <?php foreach (NOTIFICACAO_CATEGORIAS as $chave => [$titulo, $descricao]): ?>
                    <div class="form-check form-switch mb-2 ms-3">
                        <input class="form-check-input" type="checkbox" role="switch" name="<?= $chave ?>" id="notif-<?= $chave ?>" value="1"<?= $prefs[$chave] ? ' checked' : '' ?><?= $prefs["ativas"] ? '' : ' disabled' ?>>
                        <label class="form-check-label" for="notif-<?= $chave ?>"><?= e($titulo) ?></label>
                        <div class="form-text"><?= e($descricao) ?></div>
                    </div>
                <?php endforeach; ?>
                <p class="form-text mt-3 mb-0">Pedidos para seguir, pedidos de entrada e convites de comunidade chegam sempre que as notificações estiverem ligadas, porque esperam uma resposta sua.</p>
            </form>
            <?php if ($vapid = chavesVapid()): // assets/js/push.js cuida do botão ?>
                <div class="setting-row mt-3">
                    <div>
                        <strong>Notificações neste aparelho</strong>
                        <p class="text-white-50 mb-0" id="pushEstado" role="status">Receba notificações e mensagens mesmo com o site fechado.</p>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary" id="btnPush" data-chave="<?= e($vapid["public"]) ?>" hidden></button>
                </div>
            <?php endif; ?>
        </section>
        </div>
        </div>
    </main>

    <!-- Confirmação com senha (2FA e exclusão de conta) -->
    <div class="modal fade" id="modalSenha" tabindex="-1" aria-labelledby="modalSenhaTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content bg-dark text-white" id="formSenha">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalSenhaTitulo">Confirme sua senha</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <p class="form-text">Entrou com o Google? Defina uma senha em "Trocar senha" antes.</p>
                    <label for="senhaConfirmacao" class="form-label">Senha atual</label>
                    <input type="password" class="form-control" id="senhaConfirmacao" autocomplete="current-password" required>
                    <div class="error" id="senhaErro"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Confirmar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="modalExcluirConta" tabindex="-1" aria-labelledby="modalExcluirTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content bg-dark text-white" id="formExcluirConta">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalExcluirTitulo">Excluir conta</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <p>Esta ação apaga todos os seus dados e não pode ser desfeita.</p>
                    <p class="form-text">Entrou com o Google? Defina uma senha em "Trocar senha" antes.</p>
                    <label for="senhaExcluir" class="form-label">Digite sua senha para confirmar</label>
                    <input type="password" class="form-control" id="senhaExcluir" autocomplete="current-password" required>
                    <div class="error" id="excluirErro"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Excluir minha conta</button>
                </div>
            </form>
        </div>
    </div>
<?php include "includes/fim.php"; ?>
