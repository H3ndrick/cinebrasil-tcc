<?php
    include "includes/functions.php";

    $conn = connect();
    $idLogado = exigirLoginPagina($conn);
    if(!isAdm($conn, $idLogado)){
        header("Location: index.php");
        exit();
    }
    $usuarios = getAllUsuarios($conn);
    $scripts = ['assets/js/membros.js', 'assets/js/usuario/tornarADM.js', 'assets/js/usuario/removerADM.js', 'assets/js/usuario/moderarUsuario.js'];

    include "includes/head.php";
    include "includes/header.php";
?>
    <main class="container page">
        <div class="page-head">
            <div>
                <h1 class="page-eyebrow"><i class="bi bi-shield-lock"></i> Usuários</h1>
            </div>
        </div>

        <section class="painel membros-painel">
            <div class="painel-titulo"><span>Todos os usuários</span><span class="post-qnt"><?= count($usuarios) ?></span></div>
            <div class="membros" data-filtro data-busca>
                <?php foreach ($usuarios as $usuario):
                    $id = (int)$usuario["id"];
                    $isAdmUsuario = $usuario["role"] !== "user";
                    $banido = !empty($usuario["banido_em"]);
                    $suspenso = !$banido && $usuario["suspenso_ate"] && strtotime($usuario["suspenso_ate"]) > time();
                    if ($id === 1 || $id === $idLogado) {
                        $acoes = ''; // o admin principal e a própria conta não se moderam
                    } elseif ($banido || $suspenso) {
                        // bloqueado: só dá para reativar
                        $acoes = '<a href="#" data-moderar="reativar" data-id="' . $id . '"><i class="bi bi-arrow-counterclockwise"></i> Reativar</a>';
                    } elseif ($isAdmUsuario) {
                        // admin não é suspenso nem banido: primeiro tira o cargo
                        $acoes = '<a href="#" onclick="removerAdm(' . $id . ')">Remover Adm</a>';
                    } else {
                        $acoes = '<a href="#" onclick="tornarAdm(' . $id . ')">Tornar Adm</a>'
                            . '<a href="#" data-moderar="suspender" data-id="' . $id . '"><i class="bi bi-clock-history"></i> Suspender 3 dias</a>'
                            . '<a href="#" data-moderar="banir" data-id="' . $id . '"><i class="bi bi-slash-circle"></i> Banir</a>';
                    }
                    $html = membroHtml($usuario, $isAdmUsuario ? 'tag-adm' : 'tag-usuario', $isAdmUsuario ? 'Adm' : 'Usuário', $acoes, $usuario["email"]);
                    // segunda etiqueta com a situação da conta
                    if ($banido) $html = str_replace('</span></span>', '</span> <span class="badge rounded-pill tag-banido">Banido</span></span>', $html);
                    if ($suspenso) $html = str_replace('</span></span>', '</span> <span class="badge rounded-pill tag-suspenso" title="Até ' . date('d/m H:i', strtotime($usuario["suspenso_ate"])) . '">Suspenso até ' . date('d/m', strtotime($usuario["suspenso_ate"])) . '</span></span>', $html);
                    echo $html;
                endforeach; ?>
            </div>
        </section>
    </main>
<?php include "includes/fim.php"; ?>
