<?php
require_once __DIR__ . '/admin_check.php';

$produto = ["id" => "", "nome" => "", "preco" => "", "preco_antigo" => "", "imagem" => ""];

if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $stmt = $conexao->prepare("SELECT * FROM produtos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    if ($resultado->num_rows > 0) {
        $produto = $resultado->fetch_assoc();
    }
    $stmt->close();
}

$titulo = $produto["id"] === "" ? "Novo Produto" : "Editar Produto";
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&family=Orbitron:wght@400..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin_table.css?v=4">
    <link rel="stylesheet" href="responsivo.css?v=2">
    <title><?php echo e($titulo); ?> - Coffee Tasty</title>
</head>

<body>
    <main class="admin-container">
        <h1><?php echo e($titulo); ?></h1>

        <form action="produto_salvar.php" method="POST" enctype="multipart/form-data" class="admin-form">
            <?php echo csrf_campo(); ?>
            <input type="hidden" name="id" value="<?php echo e($produto['id']); ?>">

            <label>Nome</label>
            <input type="text" name="nome" class="input" required maxlength="120"
                value="<?php echo e($produto['nome']); ?>">

            <label>Preço (ex: 12.99)</label>
            <input type="number" step="0.01" min="0.01" name="preco" class="input" required
                value="<?php echo e($produto['preco']); ?>">

            <label>Preço antigo (opcional, para mostrar riscado)</label>
            <input type="number" step="0.01" min="0" name="preco_antigo" class="input"
                value="<?php echo e($produto['preco_antigo'] ?? ''); ?>">

            <label>Imagem do produto</label>
            <input type="hidden" name="imagem_atual" value="<?php echo e($produto['imagem']); ?>">

            <div class="upload-box">
                <img id="previewImagem" class="upload-preview<?php echo $produto['imagem'] === '' ? ' is-hidden' : ''; ?>"
                    src="<?php echo e($produto['imagem']); ?>" alt="Pré-visualização">

                <input type="file" id="imagemArquivo" name="imagem_arquivo" class="upload-input"
                    accept="image/png,image/jpeg,image/webp,image/gif"
                    <?php echo $produto['imagem'] === '' ? 'required' : ''; ?>>
                <label for="imagemArquivo" class="upload-btn">
                    <img src="img/store_img/cam.png" alt="">
                    <span id="uploadTexto"><?php echo $produto['imagem'] === '' ? 'Escolher imagem' : 'Trocar imagem'; ?></span>
                </label>
                <small class="upload-hint">PNG, JPG, WEBP ou GIF &middot; até 5 MB. No celular, abre a galeria ou a câmera.</small>
            </div>

            <div class="admin-form-actions">
                <button type="submit" class="button">Salvar</button>
                <a href="admin_table.php" class="btn-cancel">Cancelar</a>
            </div>
        </form>
    </main>

    <script>
        const input = document.getElementById('imagemArquivo');
        const preview = document.getElementById('previewImagem');
        const texto = document.getElementById('uploadTexto');
        input.addEventListener('change', () => {
            const f = input.files[0];
            if (!f) return;
            if (f.size > 5 * 1024 * 1024) {
                alert('A imagem passa de 5 MB. Escolha uma menor.');
                input.value = '';
                return;
            }
            preview.src = URL.createObjectURL(f);
            preview.classList.remove('is-hidden');
            texto.textContent = f.name;
        });
    </script>
</body>

</html>
