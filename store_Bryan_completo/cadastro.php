<?php
require_once __DIR__ . '/seguranca.php';
exigir_post('cadastro.html');
validar_origem();
require_once __DIR__ . '/conexao.php';

const CADASTRO_MAX_IP  = 10;     
const CADASTRO_JANELA  = 3600;   

$nome  = $_POST['nome']  ?? '';
$senha = $_POST['senha'] ?? '';

if (!is_string($nome) || !is_string($senha)) {
    http_response_code(400);
    die("Requisição inválida. <a href='cadastro.html'>Voltar</a>");
}
$nome = trim($nome);

if ($nome === '' || $senha === '') {
    die("Preencha nome e senha. <a href='cadastro.html'>Voltar</a>");
}

if (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N} ._-]{2,49}$/u', $nome)) {
    die("Nome inválido: use de 3 a 50 caracteres (letras, números, espaço, ponto, hífen ou _). <a href='cadastro.html'>Voltar</a>");
}

if (strlen($senha) < 8) {
    die("A senha precisa ter pelo menos 8 caracteres. <a href='cadastro.html'>Voltar</a>");
}
if (strlen($senha) > 72) {
    die("A senha pode ter no máximo 72 caracteres. <a href='cadastro.html'>Voltar</a>");
}
$senhas_comuns = ['12345678', '123456789', '1234567890', '11111111', '00000000', 'password', 'senha123', 'senha1234', 'qwertyui', 'abc12345', 'coffeetasty'];
if (normalizar_nome($senha) === normalizar_nome($nome) || in_array(strtolower($senha), $senhas_comuns, true)) {
    die("Escolha uma senha menos previsível (não use seu nome nem sequências comuns). <a href='cadastro.html'>Voltar</a>");
}

$chave_ip = 'cadastro_ip:' . ip_cliente();
if (limite_excedido($chave_ip, CADASTRO_MAX_IP, CADASTRO_JANELA)) {
    http_response_code(429);
    die("Muitos cadastros em pouco tempo. Tente novamente mais tarde. <a href='cadastro.html'>Voltar</a>");
}
limite_registrar($chave_ip, CADASTRO_JANELA);

$stmt = $conexao->prepare("SELECT id FROM admin WHERE nome = ?");
$stmt->bind_param("s", $nome);
$stmt->execute();
$existe = $stmt->get_result()->num_rows > 0;
$stmt->close();

if ($existe) {
    die("Já existe uma conta com esse nome. <a href='login.html'>Fazer login</a>");
}

$hash = password_hash($senha, PASSWORD_DEFAULT);
$tipo = 'usuario';   

try {
    $stmt = $conexao->prepare("INSERT INTO admin (nome, senha, tipo) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $nome, $hash, $tipo);
    $stmt->execute();
    $stmt->close();
} catch (mysqli_sql_exception $erro) {
    if ((int) $erro->getCode() === 1062) {  
        die("Já existe uma conta com esse nome. <a href='login.html'>Fazer login</a>");
    }
    throw $erro;
}

$conexao->close();
echo "Conta criada com sucesso! <a href='login.html'>Fazer login</a>";
