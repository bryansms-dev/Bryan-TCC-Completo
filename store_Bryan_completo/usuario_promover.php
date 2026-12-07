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

$stmt = $conexao->prepare('SELECT tipo FROM admin WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows === 0) {
    $stmt->close();
    header('Location: admin_table.php');
    exit;
}

$atual = $resultado->fetch_assoc()['tipo'];
$stmt->close();


if ($atual === 'admin') {
    $q = $conexao->query("SELECT COUNT(*) AS total FROM admin WHERE tipo = 'admin'");
    $total_admins = (int) ($q->fetch_assoc()['total'] ?? 0);
    if ($total_admins <= 1) {
        header('Location: admin_table.php');
        exit;
    }
}

$novo = $atual === 'admin' ? 'usuario' : 'admin';

$stmt2 = $conexao->prepare('UPDATE admin SET tipo = ? WHERE id = ?');
$stmt2->bind_param('si', $novo, $id);
$stmt2->execute();
$stmt2->close();

$conexao->close();
header('Location: admin_table.php');
exit;
