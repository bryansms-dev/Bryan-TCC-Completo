<?php

if (defined('SEGURANCA_CARREGADA')) {
    return;
}
define('SEGURANCA_CARREGADA', true);

/*true*/
const MODO_DEBUG = false;

error_reporting(E_ALL);
ini_set('display_errors', MODO_DEBUG ? '1' : '0');
ini_set('log_errors', '1');


mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

set_exception_handler(function ($erro) {
    error_log('[coffee_tasty] ' . get_class($erro) . ': ' . $erro->getMessage() . ' em ' . $erro->getFile() . ':' . $erro->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo MODO_DEBUG ? htmlspecialchars($erro->getMessage(), ENT_QUOTES, 'UTF-8') : 'Ocorreu um erro interno. Tente novamente em instantes.';
    exit;
});




function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}


function post_texto(string $campo): string
{
    $valor = $_POST[$campo] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

function usando_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    return strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function ip_cliente(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function normalizar_nome(string $nome): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($nome, 'UTF-8') : strtolower($nome);
}



function enviar_headers_seguranca(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdnjs.cloudflare.com; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; "
        . "img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; "
        . "form-action 'self'; frame-ancestors 'none'");
    header_remove('X-Powered-By');
    if (usando_https()) {
        header('Strict-Transport-Security: max-age=15552000');
    }
}
enviar_headers_seguranca();




function iniciar_sessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => usando_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('CTSESSID');
    session_start();
}

function encerrar_sessao(): void
{
    iniciar_sessao();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}





function csrf_token(): string
{
    iniciar_sessao();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}




function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_validar(): void
{
    iniciar_sessao();
    $enviado = $_POST['csrf'] ?? '';
    if (!is_string($enviado) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $enviado)) {
        http_response_code(403);
        exit('Requisição inválida (token de segurança expirado). Volte, recarregue a página e tente novamente.');
    }
}

function exigir_post(?string $redirecionar = null): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        return;
    }
    if ($redirecionar !== null) {
        header('Location: ' . $redirecionar);
        exit;
    }
    http_response_code(405);
    header('Allow: POST');
    exit('Método não permitido.');
}





function validar_origem(): void
{
    $origem = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
    if ($origem === '') {
        return; 
    }
    $permitidos = [];
    foreach (['HTTP_HOST', 'HTTP_X_FORWARDED_HOST'] as $chave) {
        if (!empty($_SERVER[$chave])) {
            $permitidos[] = strtolower(trim(explode(',', $_SERVER[$chave])[0]));
        }
    }
    $host  = strtolower((string) parse_url($origem, PHP_URL_HOST));
    $porta = parse_url($origem, PHP_URL_PORT);
    $autoridade = $host . ($porta ? ':' . $porta : '');
    if ($host === '' || !in_array($autoridade, $permitidos, true)) {
        http_response_code(403);
        exit('Origem da requisição não permitida.');
    }
}





function _limite_arquivo(string $chave): string
{
    return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ct_rl_' . hash('sha256', $chave) . '.json';
}

function _limite_ler(string $arquivo, int $janela): array
{
    if (!is_file($arquivo)) {
        return [];
    }
    $dados = json_decode((string) @file_get_contents($arquivo), true);
    if (!is_array($dados)) {
        return [];
    }
    $limite = time() - $janela;
    return array_values(array_filter($dados, function ($t) use ($limite) {
        return is_int($t) && $t > $limite;
    }));
}

function limite_excedido(string $chave, int $maximo, int $janela): bool
{
    return count(_limite_ler(_limite_arquivo($chave), $janela)) >= $maximo;
}

function limite_registrar(string $chave, int $janela): void
{
    $arquivo = _limite_arquivo($chave);
    $fp = @fopen($arquivo, 'c+');
    if (!$fp) {
        return;
    }
    flock($fp, LOCK_EX);
    $dados = json_decode((string) stream_get_contents($fp), true);
    $limite = time() - $janela;
    $dados = is_array($dados) ? array_values(array_filter($dados, function ($t) use ($limite) {
        return is_int($t) && $t > $limite;
    })) : [];
    $dados[] = time();
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($dados));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

function limite_limpar(string $chave): void
{
    @unlink(_limite_arquivo($chave));
}


const HASH_FALSO = '$2y$10$iwx5yjn0ndJwjNp5BNa3puKgxYJpL./g1ICj/Z3/ZA2u.fkm5qzSW';
