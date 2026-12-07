<?php

require_once __DIR__ . '/admin_check.php';
require_once __DIR__ . '/conexao.php';

exigir_post('admin_table.php');
csrf_validar();

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    header('Location: admin_table.php');
    exit;
}


$stmt = $conexao->prepare('SELECT imagem FROM produtos WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($row) {
    $stmt = $conexao->prepare('DELETE FROM produtos WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();

    /*remove*/
    $pasta_rel = 'img/store_img/produtos/';
    $img = $row['imagem'] ?? '';
    if ($img !== ''
        && strpos($img, $pasta_rel) === 0
        && strpos($img, '..') === false
        && is_file(__DIR__ . '/' . $img)
    ) {
        @unlink(__DIR__ . '/' . $img);
    }
}

$conexao->close();
header('Location: admin_table.php');
exit;
