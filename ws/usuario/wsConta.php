<?php
    // Ações da conta: reenviar confirmação, ligar/desligar 2FA, exportar dados e excluir conta (LGPD)
    include "../../includes/conta.php";

    $conn = connect();
    $id = exigirLogin($conn);
    $conta = getContaById($conn, $id);
    $acao = $_POST["acao"] ?? $_GET["acao"] ?? '';

    // Exportação: GET, baixa um JSON com todos os dados da conta
    if($_SERVER["REQUEST_METHOD"] == "GET" && $acao === 'exportar'){
        $dados = exportarDadosUsuario($conn, $id);
        disconnect($conn);
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="cinebrasil-meus-dados.json"');
        echo json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if($_SERVER["REQUEST_METHOD"] != "POST"){
        responderJson(['success' => false, 'mensagem' => 'Método não permitido.'], 405);
    }

    // chave geral e uma por tipo: o que vier desmarcado fica desligado (não pede senha)
    if($acao === 'notificacoes'){
        salvarPreferenciasNotificacao($conn, $id, $_POST);
        responderJson(['success' => true, 'mensagem' => 'Preferências salvas.']);
    }

    // ações sensíveis pedem a senha atual
    $senhaConfere = password_verify($_POST["senha"] ?? '', $conta["senha"]);

    switch($acao){
        case 'reenviarConfirmacao':
            if($conta["email_verificado_em"]){
                responderJson(['success' => false, 'mensagem' => 'Seu e-mail já está confirmado.']);
            }
            if(count(tentativasRecentes('confirmacao', 3600)) >= 3){
                responderJson(['success' => false, 'mensagem' => 'Muitos envios. Tente daqui a uma hora.']);
            }
            registrarTentativa('confirmacao', 3600);
            $ok = enviarConfirmacaoEmail($conn, $conta);
            responderJson(['success' => $ok, 'mensagem' => $ok ? 'Enviamos um novo link para o seu e-mail.' : 'Não foi possível enviar o e-mail agora.']);

        case 'twofa':
            if(!$senhaConfere){
                responderJson(['success' => false, 'mensagem' => 'Senha incorreta.']);
            }
            $ativar = ($_POST["ativar"] ?? '') === '1' ? 1 : 0;
            if($ativar && !$conta["email_confirmado"]){
                // o link vai daqui porque o admin não tem o botão de reenviar (aparece como confirmado)
                $enviou = false;
                if(count(tentativasRecentes('confirmacao', 3600)) < 3){
                    registrarTentativa('confirmacao', 3600);
                    $enviou = enviarConfirmacaoEmail($conn, $conta);
                }
                responderJson(['success' => false, 'mensagem' => 'Confirme seu e-mail antes de ativar a verificação em duas etapas. '
                    . ($enviou ? 'Enviamos o link para você.' : 'Não foi possível enviar o link agora, tente mais tarde.')]);
            }
            $stmt = mysqli_prepare($conn, "UPDATE usuarios SET twofa_email = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $ativar, $id);
            mysqli_stmt_execute($stmt);
            sendMail($conta["email"], 'Verificação em duas etapas ' . ($ativar ? 'ativada' : 'desativada') . ' — Cine Brasil',
                "Olá, {$conta["username"]}.\n\nA verificação em duas etapas da sua conta foi " . ($ativar ? 'ativada' : 'desativada') . " em " . date('d/m/Y \à\s H:i') . ".\n\nSe NÃO foi você, troque sua senha.\n");
            responderJson(['success' => true, 'mensagem' => $ativar ? 'Verificação em duas etapas ativada.' : 'Verificação em duas etapas desativada.']);

        case 'excluir':
            if(!$senhaConfere){
                responderJson(['success' => false, 'mensagem' => 'Senha incorreta.']);
            }
            if($id === 1){
                responderJson(['success' => false, 'mensagem' => 'A conta oficial não pode ser excluída.']);
            }
            $ok = excluirContaUsuario($conn, $id);
            if($ok){
                setcookie("token", "", ['expires' => time() - 3600, 'path' => '/']);
                sendMail($conta["email"], 'Sua conta foi excluída — Cine Brasil',
                    "Olá, {$conta["username"]}.\n\nSua conta e os dados associados a ela foram excluídos em " . date('d/m/Y \à\s H:i') . ", como você pediu.\n");
            }
            responderJson(['success' => $ok, 'mensagem' => $ok ? 'Conta excluída.' : 'Não foi possível excluir a conta.']);
    }

    responderJson(['success' => false, 'mensagem' => 'Ação inválida.'], 400);
