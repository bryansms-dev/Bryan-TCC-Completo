<?php

require_once __DIR__ . '/seguranca.php';
require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/config_pix.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function pix_resposta(int $codigo, array $dados): void
{
    http_response_code($codigo);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

function pix_crc16(string $payload): string
{
    $crc = 0xFFFF;
    for ($i = 0, $n = strlen($payload); $i < $n; $i++) {
        $crc ^= ord($payload[$i]) << 8;
        for ($j = 0; $j < 8; $j++) {
            $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
            $crc &= 0xFFFF;
        }
    }
    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}

function pix_campo(string $id, string $valor): string
{
    return $id . str_pad((string) strlen($valor), 2, '0', STR_PAD_LEFT) . $valor;
}

function pix_payload(int $centavos): string
{
    $valor = sprintf('%d.%02d', intdiv($centavos, 100), $centavos % 100);

    
    $nome   = mb_substr(PIX_NOME, 0, 25);
    $cidade = mb_substr(PIX_CIDADE, 0, 15);

    $conta = pix_campo('00', 'br.gov.bcb.pix') . pix_campo('01', PIX_CHAVE);
    $payload = '000201'
        . pix_campo('26', $conta)
        . '52040000'
        . '5303986'
        . pix_campo('54', $valor)
        . '5802BR'
        . pix_campo('59', $nome)
        . pix_campo('60', $cidade)
        . '62070503***'
        . '6304';

    return $payload . pix_crc16($payload);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    pix_resposta(405, ['erro' => 'Método não permitido.']);
}
validar_origem();

/*30 pix max*/
const PIX_MAX_IP  = 30;
const PIX_JANELA  = 600;
$chave_pix = 'pix_ip:' . ip_cliente();
if (limite_excedido($chave_pix, PIX_MAX_IP, PIX_JANELA)) {
    pix_resposta(429, ['erro' => 'Muitas tentativas. Aguarde alguns minutos.']);
}
limite_registrar($chave_pix, PIX_JANELA);

$corpo = file_get_contents('php://input', false, null, 0, 20000);
$dados = json_decode($corpo === false ? '' : $corpo, true);
$itens = is_array($dados) ? ($dados['itens'] ?? null) : null;

if (!is_array($itens) || count($itens) === 0 || count($itens) > 50) {
    pix_resposta(400, ['erro' => 'Carrinho inválido.']);
}

$quantidades = [];
foreach ($itens as $item) {
    $id  = is_array($item) ? ($item['id'] ?? null) : null;
    $qtd = is_array($item) ? ($item['quantidade'] ?? null) : null;

    
    if (is_string($id) && ctype_digit($id)) {
        $id = (int) $id;
    }
    if (is_string($qtd) && ctype_digit($qtd)) {
        $qtd = (int) $qtd;
    }

    if (!is_int($id) || $id < 1 || !is_int($qtd) || $qtd < 1 || $qtd > 99) {
        pix_resposta(400, ['erro' => 'Carrinho inválido.']);
    }
    $quantidades[$id] = ($quantidades[$id] ?? 0) + $qtd;
    if ($quantidades[$id] > 99) {
        pix_resposta(400, ['erro' => 'Quantidade máxima por produto: 99.']);
    }
}

$ids = array_keys($quantidades);
$marcadores = implode(',', array_fill(0, count($ids), '?'));
$stmt = $conexao->prepare("SELECT id, preco FROM produtos WHERE id IN ($marcadores)");
$stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
$stmt->execute();
$resultado = $stmt->get_result();

$precos = [];
while ($linha = $resultado->fetch_assoc()) {
    $precos[(int) $linha['id']] = (int) round(((float) $linha['preco']) * 100);
}
$stmt->close();
$conexao->close();

$total = 0;
foreach ($quantidades as $id => $qtd) {
    if (!isset($precos[$id])) {
        pix_resposta(422, ['erro' => 'Um dos produtos do carrinho não está mais disponível. Atualize a página.']);
    }
    $total += $precos[$id] * $qtd;
}

if ($total <= 0 || $total > 99999999) {
    pix_resposta(422, ['erro' => 'Valor da compra inválido.']);
}

pix_resposta(200, [
    'valor'   => $total / 100,
    'payload' => pix_payload($total),
]);
