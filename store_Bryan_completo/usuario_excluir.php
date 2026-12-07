<?php

require_once __DIR__ . '/admin_check.php';
exigir_post('admin_table.php');
csrf_validar();

$id = (int) post_texto('id');
$meu_id = (int) $_SESSION['usuario_id'];

if ($id <= 0 || $id === $meu_id) {
    header('Location: admin_table.php');
    exit;
}


$stmt = $conexao->prepare("SELECT tipo FROM admin WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$alvo = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$alvo) {
    header('Location: admin_table.php');
    exit;
}

if ($alvo['tipo'] === 'admin') {
    $q = $conexao->query("SELECT COUNT(*) AS total FROM admin WHERE tipo = 'admin'");
    $total_admins = (int) ($q->fetch_assoc()['total'] ?? 0);
    if ($total_admins <= 1) {
        
        header('Location: admin_table.php');
        exit;
    }
}

$stmt = $conexao->prepare('DELETE FROM admin WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

$conexao->close();
header('Location: admin_table.php');
exit;
