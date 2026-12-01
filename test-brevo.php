<?php
/**
 * Script temporário de teste de conectividade com a API Brevo.
 *
 * USO LOCAL (Laragon):
 *   php test-brevo.php seu@email.com
 *
 * USO NO NAVEGADOR:
 *   http://localhost/Gymflow/test-brevo.php?email=seu@email.com
 *
 * IMPORTANTE: Delete este arquivo após validar a integração.
 * Ele NÃO deve ser enviado para produção.
 */

// Previne execução acidental em produção.
if (strpos($_SERVER['HTTP_HOST'] ?? '', 'quaiati.com.br') !== false) {
    http_response_code(403);
    exit('Este script é apenas para testes locais.');
}

error_reporting(E_ALL);
ini_set('display_errors', '1');

$emailDestino = $argv[1] ?? ($_GET['email'] ?? '');

if ($emailDestino === '' || !filter_var($emailDestino, FILTER_VALIDATE_EMAIL)) {
    echo "=== TESTE BREVO ===\n\n";
    echo "Uso: php test-brevo.php seu@email.com\n";
    echo "Ou via navegador: test-brevo.php?email=seu@email.com\n\n";
    exit(1);
}

echo "=== TESTE DE CONECTIVIDADE BREVO ===\n\n";

// 1. Verifica extensão cURL.
echo "[1/5] Verificando extensão cURL... ";
if (!extension_loaded('curl')) {
    echo "FALHOU\n";
    echo "ERRO: Extensão cURL não está habilitada.\n";
    echo "No Laragon: Menu > PHP > Extensions > curl\n";
    exit(1);
}
echo "OK\n";

// 2. Verifica arquivo de configuração.
echo "[2/5] Verificando config/brevo.local.php... ";
$configPath = __DIR__ . '/config/brevo.local.php';
if (!is_file($configPath)) {
    echo "FALHOU\n";
    echo "ERRO: Arquivo config/brevo.local.php não encontrado.\n";
    echo "Copie config/brevo.example.php como config/brevo.local.php\n";
    echo "e preencha com sua chave da API e remetente autorizado.\n";
    exit(1);
}

$config = require $configPath;
$apiKey = trim((string) ($config['api_key'] ?? ''));
$senderEmail = trim((string) ($config['sender_email'] ?? ''));
$senderName = trim((string) ($config['sender_name'] ?? 'GymFlow'));

if ($apiKey === '') {
    echo "FALHOU\n";
    echo "ERRO: Chave da API não configurada em config/brevo.local.php\n";
    exit(1);
}

if ($senderEmail === '' || !filter_var($senderEmail, FILTER_VALIDATE_EMAIL)) {
    echo "FALHOU\n";
    echo "ERRO: Remetente inválido em config/brevo.local.php\n";
    echo "Valor atual: '{$senderEmail}'\n";
    exit(1);
}
echo "OK (remetente: {$senderEmail})\n";

// 3. Testa conectividade HTTPS com a API.
echo "[3/5] Testando conectividade HTTPS com api.brevo.com... ";
$ch = curl_init('https://api.brevo.com/v3/account');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json',
        'api-key: ' . $apiKey,
    ],
]);

$resposta = curl_exec($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$erroCurl = curl_error($ch);
$errnoCurl = curl_errno($ch);
curl_close($ch);

if ($errnoCurl !== 0) {
    echo "FALHOU\n";
    echo "ERRO cURL: [{$errnoCurl}] {$erroCurl}\n";
    echo "Verifique se o servidor tem acesso externo à porta 443.\n";
    exit(1);
}

if ($httpCode === 401 || $httpCode === 403) {
    echo "FALHOU (HTTP {$httpCode})\n";
    echo "ERRO: Chave da API inválida ou sem permissão.\n";
    echo "Verifique sua chave em https://app.brevo.com/settings/keys/api\n";
    exit(1);
}

if ($httpCode >= 500) {
    echo "FALHOU (HTTP {$httpCode})\n";
    echo "ERRO: Servidor da Brevo indisponível. Tente mais tarde.\n";
    exit(1);
}

echo "OK (HTTP {$httpCode})\n";

// 4. Envia e-mail de teste.
echo "[4/5] Enviando e-mail de teste para {$emailDestino}... ";

$codigoTeste = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

$htmlBody = '<div style="font-family:Arial,sans-serif;background:#0b0b0b;color:#ffffff;padding:40px 20px;text-align:center;">'
    . '<div style="background:#151515;border-radius:12px;padding:30px;max-width:480px;margin:0 auto;">'
    . '<h2 style="margin:0 0 10px;color:#ffb000;">GymFlow - Teste</h2>'
    . '<p style="margin:0 0 20px;color:#c0c0c0;">Este é um e-mail de teste da integração com a Brevo.</p>'
    . '<div style="font-size:36px;font-weight:700;letter-spacing:8px;color:#ffb000;margin:20px 0;">'
    . htmlspecialchars($codigoTeste, ENT_QUOTES, 'UTF-8') . '</div>'
    . '<p style="margin:20px 0 0;color:#999999;font-size:13px;">Se você recebeu este e-mail, a integração está funcionando corretamente.</p>'
    . '</div></div>';

$textBody = "GymFlow - Teste de integração\n\nSeu código de teste: {$codigoTeste}\n\nSe você recebeu este e-mail, a integração está funcionando.";

$payload = json_encode([
    'sender' => ['name' => $senderName, 'email' => $senderEmail],
    'to' => [['email' => $emailDestino]],
    'subject' => 'Teste de integração GymFlow - Brevo',
    'htmlContent' => $htmlBody,
    'textContent' => $textBody,
], JSON_UNESCAPED_UNICODE);

$ch = curl_init('https://api.brevo.com/v3/smtp/email');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Accept: application/json',
        'api-key: ' . $apiKey,
    ],
]);

$respostaEnvio = curl_exec($ch);
$httpCodeEnvio = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$erroEnvio = curl_error($ch);
$errnoEnvio = curl_errno($ch);
curl_close($ch);

if ($errnoEnvio !== 0) {
    echo "FALHOU\n";
    echo "ERRO cURL no envio: [{$errnoEnvio}] {$erroEnvio}\n";
    exit(1);
}

$dadosResposta = json_decode((string) $respostaEnvio, true);

if ($httpCodeEnvio === 201 && !empty($dadosResposta['messageId'])) {
    echo "OK\n";
    echo "      Message ID: {$dadosResposta['messageId']}\n";
} else {
    echo "FALHOU (HTTP {$httpCodeEnvio})\n";
    $msgErro = $dadosResposta['message'] ?? $dadosResposta['code'] ?? 'Desconhecido';
    echo "ERRO: {$msgErro}\n";
    if ($httpCodeEnvio === 400 && stripos((string) $msgErro, 'sender') !== false) {
        echo "DICA: O remetente '{$senderEmail}' precisa estar autorizado na Brevo.\n";
        echo "      Acesse: https://app.brevo.com/settings/advanced/senders\n";
    }
    exit(1);
}

// 5. Resultado final.
echo "[5/5] Validação concluída.\n\n";
echo "=== RESULTADO ===\n";
echo "Todos os testes passaram com sucesso!\n";
echo "Código de teste enviado: {$codigoTeste}\n";
echo "Verifique a caixa de entrada de: {$emailDestino}\n\n";
echo "IMPORTANTE: Delete este arquivo (test-brevo.php) após validar.\n";
echo "Ele NÃO deve ser enviado para produção.\n";