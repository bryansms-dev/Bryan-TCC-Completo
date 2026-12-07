<?php
require_once __DIR__ . '/seguranca.php';
exigir_post('login.html');      
validar_origem();
iniciar_sessao();
require_once __DIR__ . '/conexao.php';

const LOGIN_MAX_CONTA = 5;      
const LOGIN_MAX_IP    = 30;     
const LOGIN_JANELA    = 900;    

$nome  = $_POST['nome']  ?? '';
$senha = $_POST['senha'] ?? '';

if (!is_string($nome) || !is_string($senha)) {
    http_response_code(400);
    die("Requisição inválida. <a href='login.html'>Voltar</a>");
}
$nome = trim($nome);

if ($nome === '' || $senha === '') {
    die("Preencha nome e senha. <a href='login.html'>Voltar</a>");
}

$chave_conta = 'login_conta:' . normalizar_nome($nome);
$chave_ip    = 'login_ip:' . ip_cliente();

if (limite_excedido($chave_conta, LOGIN_MAX_CONTA, LOGIN_JANELA) || limite_excedido($chave_ip, LOGIN_MAX_IP, LOGIN_JANELA)) {
    http_response_code(429);
    die("Muitas tentativas de login. Aguarde alguns minutos e tente novamente. <a href='login.html'>Voltar</a>");
}

$usuario = null;
if (strlen($nome) <= 100 && strlen($senha) <= 1024) {
    $stmt = $conexao->prepare("SELECT id, nome, senha, tipo FROM admin WHERE nome = ?");
    $stmt->bind_param("s", $nome);
    $stmt->execute();
    $usuario = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}


$senha_ok = password_verify($senha, $usuario['senha'] ?? HASH_FALSO);

if ($usuario && $senha_ok) {
    limite_limpar($chave_conta);

    /*token*/
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['usuario_id']    = (int) $usuario['id'];
    $_SESSION['usuario_nome']  = $usuario['nome'];
    $_SESSION['tipo']          = $usuario['tipo'];
    $_SESSION['ultimo_acesso'] = time();

    /*hash*/
    if (password_needs_rehash($usuario['senha'], PASSWORD_DEFAULT)) {
        $novo_hash = password_hash($senha, PASSWORD_DEFAULT);
        $up = $conexao->prepare("UPDATE admin SET senha = ? WHERE id = ?");
        $up->bind_param("si", $novo_hash, $usuario['id']);
        $up->execute();
        $up->close();
    }

    $conexao->close();
    header("Location: " . ($usuario['tipo'] === 'admin' ? "admin_table.php" : "conta.php"));
    exit();
}

limite_registrar($chave_conta, LOGIN_JANELA);
limite_registrar($chave_ip, LOGIN_JANELA);
$conexao->close();
http_response_code(401);
echo "Nome ou senha inválidos. <a href='login.html'>Tentar novamente</a> | <a href='cadastro.html'>Cadastre-se</a>";
