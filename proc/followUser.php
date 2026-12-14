<?php
include "../includes/functions.php";
header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    responderJson(["success" => false, "message" => "Método não permitido"], 405);
}

$conn = connect();

if (!isset($_COOKIE["token"]) || !getIdUsuarioByToken($conn, $_COOKIE["token"])) {
    echo json_encode(["success" => false, "message" => "Usuário não autenticado"]);
    exit();
}

$idLogado = getIdUsuarioByToken($conn, $_COOKIE["token"])["id_usuario"];
$idPerfil = intval($_POST["idPerfil"]);
$action = $_POST["action"];

if ($idPerfil == $idLogado) {
    echo json_encode(["success" => false, "message" => "Você não pode seguir a si mesmo"]);
    exit();
}

if ($action == "follow" && (bloqueou($conn, $idLogado, $idPerfil) || bloqueou($conn, $idPerfil, $idLogado))) {
    echo json_encode(["success" => false, "message" => "Não é possível seguir: há um bloqueio entre vocês."]);
    exit();
}

$alvo = getUsuarioById($conn, $idPerfil);
if (!$alvo) {
    echo json_encode(["success" => false, "message" => "Usuário não encontrado"]);
    exit();
}

if ($action == "follow" && $alvo["privado"] && !isFollowing($conn, $idLogado, $idPerfil)) {
    // perfil privado: vira pedido, que o dono aceita ou recusa pelas notificações
    chatSql($conn, "INSERT IGNORE INTO pedidos_seguir (id_solicitante, id_alvo) VALUES (?, ?)", "ii", $idLogado, $idPerfil);
    notificar($conn, $idPerfil, $idLogado, 'pedido', "perfil.php?id=$idLogado");
    echo json_encode(["success" => true, "action" => "solicitado", "followers" => getFollowersCount($conn, $idPerfil), "following" => getFollowingCount($conn, $idPerfil)]);
    exit();
}

if ($action == "follow") {
    $success = followUser($conn, $idLogado, $idPerfil);
    if ($success) notificar($conn, $idPerfil, $idLogado, 'seguiu', "perfil.php?id=$idLogado");
} elseif ($action == "unfollow") {
    resolverPedidoSeguir($conn, $idLogado, $idPerfil, false); // cancela o pedido, se houver
    $success = unfollowUser($conn, $idLogado, $idPerfil);
} else {
    echo json_encode(["success" => false, "message" => "Ação inválida"]);
    exit();
}

if ($success) {
    $followers = getFollowersCount($conn, $idPerfil);
    $following = getFollowingCount($conn, $idPerfil);
    echo json_encode(["success" => true, "followers" => $followers, "following" => $following, "action" => $action]);
} else {
    echo json_encode(["success" => false, "message" => "Erro ao executar ação"]);
}
