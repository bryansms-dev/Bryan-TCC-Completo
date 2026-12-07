<?php
require_once __DIR__ . '/seguranca.php';
require_once __DIR__ . '/conexao.php';

iniciar_sessao();


header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

const SESSAO_INATIVIDADE_MAX = 7200; // 2 horas sem uso encerram a sessão

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.html");
    exit();
}

if (isset($_SESSION['ultimo_acesso']) && (time() - (int) $_SESSION['ultimo_acesso']) > SESSAO_INATIVIDADE_MAX) {
    encerrar_sessao();
    header("Location: login.html");
    exit();
}
$_SESSION['ultimo_acesso'] = time();

// Revalida no banco a cada requisição: usuário excluído ou rebaixado perde o acesso na hora.
$id_sessao = (int) $_SESSION['usuario_id'];
$stmt = $conexao->prepare("SELECT nome, tipo FROM admin WHERE id = ?");
$stmt->bind_param("i", $id_sessao);
$stmt->execute();
$usuario_atual = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$usuario_atual) {
    encerrar_sessao();
    header("Location: login.html");
    exit();
}

$_SESSION['usuario_nome'] = $usuario_atual['nome'];
$_SESSION['tipo']         = $usuario_atual['tipo'];
