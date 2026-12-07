<?php

require_once __DIR__ . '/admin_check.php';   // já carrega seguranca.php + sessão + checa admin
require_once __DIR__ . '/conexao.php';

exigir_post('admin_table.php');
csrf_validar();


$id            = post_texto('id');
$nome          = post_texto('nome');
$preco_raw     = post_texto('preco');
$preco_antigo_raw = post_texto('preco_antigo');
$imagem        = post_texto('imagem_atual');


if ($nome === '' || mb_strlen($nome) > 120) {
    die('Nome inválido (obrigatório, máximo 120 caracteres). <a href="javascript:history.back()">Voltar</a>');
}


$preco = filter_var(str_replace(',', '.', $preco_raw), FILTER_VALIDATE_FLOAT);
if ($preco === false || $preco <= 0) {
    die('Preço inválido. Use um valor numérico maior que zero. <a href="javascript:history.back()">Voltar</a>');
}


$preco_antigo = null;
if ($preco_antigo_raw !== '') {
    $tmp = filter_var(str_replace(',', '.', $preco_antigo_raw), FILTER_VALIDATE_FLOAT);
    if ($tmp === false || $tmp < 0) {
        die('Preço antigo inválido. <a href="javascript:history.back()">Voltar</a>');
    }
    $preco_antigo = $tmp;
}


$pasta_rel = 'img/store_img/produtos/';
if ($imagem !== '') {
    
    $imagem = str_replace('\\', '/', $imagem);
    if (strpos($imagem, '..') !== false
        || strpos($imagem, $pasta_rel) !== 0
        || !preg_match('#^img/store_img/produtos/[a-zA-Z0-9._-]+$#', $imagem)
    ) {
        $imagem = ''; /*força upload*/
    }
}



$imagem_antiga = $imagem; 

if (isset($_FILES['imagem_arquivo']) && $_FILES['imagem_arquivo']['error'] !== UPLOAD_ERR_NO_FILE) {
    $f = $_FILES['imagem_arquivo'];

    if ($f['error'] !== UPLOAD_ERR_OK) {
        die("Erro no envio da imagem (código {$f['error']}). <a href=\"javascript:history.back()\">Voltar</a>");
    }
    if ($f['size'] > 5 * 1024 * 1024) {
        die('Imagem maior que 5 MB. <a href="javascript:history.back()">Voltar</a>');
    }

    
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $permitidos = [
        'image/png'  => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    if (!isset($permitidos[$mime])) {
        die('Formato não permitido. Use PNG, JPG, WEBP ou GIF. <a href="javascript:history.back()">Voltar</a>');
    }

    
    if (@getimagesize($f['tmp_name']) === false) {
        die('Arquivo enviado não é uma imagem válida. <a href="javascript:history.back()">Voltar</a>');
    }

    $pasta = __DIR__ . '/' . $pasta_rel;
    if (!is_dir($pasta)) {
        mkdir($pasta, 0755, true);
    }

    $nomeArquivo = bin2hex(random_bytes(16)) . '.' . $permitidos[$mime];
    $destino = $pasta . $nomeArquivo;

    if (!move_uploaded_file($f['tmp_name'], $destino)) {
        die('Não foi possível salvar a imagem. <a href="javascript:history.back()">Voltar</a>');
    }

    
    @chmod($destino, 0644);

    $imagem = $pasta_rel . $nomeArquivo;
}

if ($nome === '' || $preco === false || $imagem === '') {
    die('Preencha nome, preço e imagem. <a href="admin_table.php">Voltar</a>');
}



try {
    if ($id === '') {
        // INSERT
        $stmt = $conexao->prepare(
            'INSERT INTO produtos (nome, preco, preco_antigo, imagem) VALUES (?, ?, ?, ?)'
        );
        $stmt->bind_param('sdds', $nome, $preco, $preco_antigo, $imagem);
    } else {
        // UPDATE
        $id = (int) $id;
        if ($id <= 0) {
            die('ID inválido. <a href="admin_table.php">Voltar</a>');
        }

        $stmt = $conexao->prepare(
            'UPDATE produtos SET nome = ?, preco = ?, preco_antigo = ?, imagem = ? WHERE id = ?'
        );
        $stmt->bind_param('sddsi', $nome, $preco, $preco_antigo, $imagem, $id);
    }

    $stmt->execute();
    $stmt->close();
} catch (Throwable $e) {
    // Se a gravação falhar e acabamos de fazer upload, remove o arquivo novo
    if (isset($destino) && is_file($destino)) {
        @unlink($destino);
    }
    throw $e; // deixa o handler de seguranca.php tratar
}



if ($imagem_antiga !== ''
    && $imagem_antiga !== $imagem
    && strpos($imagem_antiga, $pasta_rel) === 0
    && is_file(__DIR__ . '/' . $imagem_antiga)
) {
    @unlink(__DIR__ . '/' . $imagem_antiga);
}

$conexao->close();
header('Location: admin_table.php');
exit;
