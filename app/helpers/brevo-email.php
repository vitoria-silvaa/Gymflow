<?php
/**
 * Helper de envio de e-mails transacionais via API REST da Brevo.
 *
 * Utiliza cURL para POST em https://api.brevo.com/v3/smtp/email.
 * Credenciais carregadas de config/brevo.local.php (não versionado).
 *
 * USO:
 *   require_once __DIR__ . '/../helpers/brevo-email.php';
 *   $resultado = brevoEnviarEmailTransacional($destinatario, $assunto, $htmlBody);
 */

/**
 * Carrega a configuração da Brevo.
 *
 * @return array Configuração com api_key, sender_email e sender_name.
 * @throws RuntimeException Se o arquivo de configuração não existir ou for inválido.
 */
function brevoCarregarConfiguracao(): array
{
    $arquivo = __DIR__ . '/../../config/brevo.local.php';

    if (!is_file($arquivo)) {
        throw new RuntimeException(
            'Arquivo config/brevo.local.php não encontrado. '
            . 'Copie config/brevo.example.php e preencha com suas credenciais.'
        );
    }

    $config = require $arquivo;

    if (!is_array($config)) {
        throw new RuntimeException('Configuração da Brevo inválida.');
    }

    $apiKey = trim((string) ($config['api_key'] ?? ''));
    $senderEmail = trim((string) ($config['sender_email'] ?? ''));
    $senderName = trim((string) ($config['sender_name'] ?? 'GymFlow'));

    if ($apiKey === '') {
        throw new RuntimeException(
            'Chave da API Brevo não configurada em config/brevo.local.php.'
        );
    }

    if ($senderEmail === '' || !filter_var($senderEmail, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException(
            'Remetente inválido ou não configurado em config/brevo.local.php.'
        );
    }

    return [
        'api_key' => $apiKey,
        'sender_email' => $senderEmail,
        'sender_name' => $senderName,
    ];
}

/**
 * Registra mensagem nos logs privados da Brevo.
 * Nunca inclui códigos de verificação, chaves de API ou dados sensíveis.
 *
 * @param string $nivel   Nível do log: INFO, WARN, ERROR.
 * @param string $mensagem Mensagem descritiva.
 * @param array  $contexto Dados adicionais seguros para diagnóstico.
 */
function brevoLog(string $nivel, string $mensagem, array $contexto = []): void
{
    $entrada = sprintf(
        "[%s] [BREVO][%s] %s %s\n",
        date('Y-m-d H:i:s'),
        $nivel,
        $mensagem,
        $contexto ? json_encode($contexto, JSON_UNESCAPED_UNICODE) : ''
    );

    $dirLogs = __DIR__ . '/../../logs';

    if (!is_dir($dirLogs)) {
        @mkdir($dirLogs, 0755, true);
    }

    @file_put_contents($dirLogs . '/brevo.log', $entrada, FILE_APPEND | LOCK_EX);
}

/**
 * Verifica limites de envio por IP para evitar abuso da API.
 *
 * Limites:
 * - 3 envios por minuto por IP
 * - 10 envios por hora por IP
 *
 * @return array|null Null se permitido; array com erro e cooldown se bloqueado.
 */
function brevoVerificarRateLimitPorIp(): ?array
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $chaveMinuto = 'brevo_rl_min_' . md5($ip);
    $chaveHora = 'brevo_rl_hora_' . md5($ip);

    $agora = time();

    // Janela de 1 minuto: máximo 3 envios.
    $janelaMinuto = (int) ($_SESSION[$chaveMinuto . '_inicio'] ?? 0);
    $contagemMinuto = (int) ($_SESSION[$chaveMinuto . '_count'] ?? 0);

    if ($agora - $janelaMinuto > 60) {
        $contagemMinuto = 0;
        $janelaMinuto = $agora;
    }

    if ($contagemMinuto >= 3) {
        $espera = 60 - ($agora - $janelaMinuto);
        return [
            'erro' => 'Muitas solicitações. Aguarde antes de tentar novamente.',
            'cooldown' => max(1, $espera),
        ];
    }

    // Janela de 1 hora: máximo 10 envios.
    $janelaHora = (int) ($_SESSION[$chaveHora . '_inicio'] ?? 0);
    $contagemHora = (int) ($_SESSION[$chaveHora . '_count'] ?? 0);

    if ($agora - $janelaHora > 3600) {
        $contagemHora = 0;
        $janelaHora = $agora;
    }

    if ($contagemHora >= 10) {
        return [
            'erro' => 'Limite horário de envios atingido. Tente novamente mais tarde.',
            'cooldown' => 3600 - ($agora - $janelaHora),
        ];
    }

    // Incrementa contadores.
    $_SESSION[$chaveMinuto . '_inicio'] = $janelaMinuto;
    $_SESSION[$chaveMinuto . '_count'] = $contagemMinuto + 1;
    $_SESSION[$chaveHora . '_inicio'] = $janelaHora;
    $_SESSION[$chaveHora . '_count'] = $contagemHora + 1;

    return null;
}

/**
 * Envia um e-mail transacional via API REST da Brevo usando cURL.
 *
 * @param string $destinatario E-mail do destinatário.
 * @param string $assunto      Assunto do e-mail.
 * @param string $htmlBody     Corpo do e-mail em HTML.
 * @param string $textBody     Versão texto simples (opcional).
 *
 * @return array ['ok' => bool, 'message_id' => string|null, 'erro' => string|null]
 */
function brevoEnviarEmailTransacional(
    string $destinatario,
    string $assunto,
    string $htmlBody,
    string $textBody = ''
): array {
    // Verifica se cURL está disponível.
    if (!extension_loaded('curl')) {
        brevoLog('ERROR', 'Extensão cURL não está habilitada no PHP.');
        return [
            'ok' => false,
            'message_id' => null,
            'erro' => 'Serviço de e-mail indisponível. Contate o suporte.',
        ];
    }

    // Carrega configuração.
    try {
        $config = brevoCarregarConfiguracao();
    } catch (RuntimeException $e) {
        brevoLog('ERROR', 'Falha ao carregar configuração.', [
            'motivo' => $e->getMessage(),
        ]);
        return [
            'ok' => false,
            'message_id' => null,
            'erro' => 'Serviço de e-mail não configurado. Contate o suporte.',
        ];
    }

    // Monta payload JSON conforme documentação da Brevo.
    $payload = [
        'sender' => [
            'name' => $config['sender_name'],
            'email' => $config['sender_email'],
        ],
        'to' => [
            ['email' => $destinatario],
        ],
        'subject' => $assunto,
        'htmlContent' => $htmlBody,
    ];

    if ($textBody !== '') {
        $payload['textContent'] = $textBody;
    }

    $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE);

    if ($jsonPayload === false) {
        brevoLog('ERROR', 'Falha ao codificar payload JSON.');
        return [
            'ok' => false,
            'message_id' => null,
            'erro' => 'Erro interno ao preparar o e-mail.',
        ];
    }

    // Executa requisição HTTPS POST via cURL.
    $ch = curl_init('https://api.brevo.com/v3/smtp/email');

    if ($ch === false) {
        brevoLog('ERROR', 'Falha ao inicializar cURL.');
        return [
            'ok' => false,
            'message_id' => null,
            'erro' => 'Erro interno ao conectar ao serviço de e-mail.',
        ];
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $jsonPayload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json',
            'api-key: ' . $config['api_key'],
        ],
    ]);

    $resposta = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $erroCurl = curl_error($ch);
    $errnoCurl = curl_errno($ch);
    curl_close($ch);

    // Falha de conexão cURL.
    if ($errnoCurl !== 0) {
        brevoLog('ERROR', 'Falha de conexão cURL.', [
            'errno' => $errnoCurl,
            'erro' => $erroCurl,
            'destinatario_hash' => substr(md5($destinatario), 0, 8),
        ]);
        return [
            'ok' => false,
            'message_id' => null,
            'erro' => 'Não foi possível conectar ao serviço de e-mail. Tente novamente.',
        ];
    }

    // Decodifica resposta da API.
    $dadosResposta = json_decode((string) $resposta, true);

    // Sucesso: HTTP 201 Created.
    if ($httpCode === 201 && is_array($dadosResposta) && !empty($dadosResposta['messageId'])) {
        brevoLog('INFO', 'E-mail aceito pela Brevo.', [
            'message_id' => $dadosResposta['messageId'],
            'destinatario_hash' => substr(md5($destinatario), 0, 8),
        ]);
        return [
            'ok' => true,
            'message_id' => $dadosResposta['messageId'],
            'erro' => null,
        ];
    }

    // Trata erros específicos da API.
    $mensagemErro = 'Falha ao enviar e-mail. Tente novamente.';

    if ($httpCode === 401 || $httpCode === 403) {
        $mensagemErro = 'Chave de API inválida ou sem permissão.';
        brevoLog('ERROR', 'Autenticação falhou na API Brevo.', [
            'http_code' => $httpCode,
        ]);
    } elseif ($httpCode === 400) {
        $detalhe = $dadosResposta['message'] ?? $dadosResposta['code'] ?? 'Bad Request';
        $mensagemErro = 'Dados inválidos enviados ao serviço de e-mail.';
        brevoLog('WARN', 'Requisição inválida à API Brevo.', [
            'http_code' => $httpCode,
            'detalhe' => (string) $detalhe,
        ]);
    } elseif ($httpCode === 429) {
        $mensagemErro = 'Limite de envios da Brevo atingido. Tente mais tarde.';
        brevoLog('WARN', 'Rate limit da API Brevo atingido.', [
            'http_code' => $httpCode,
        ]);
    } elseif ($httpCode >= 500) {
        $mensagemErro = 'Serviço de e-mail temporariamente indisponível.';
        brevoLog('ERROR', 'Erro do servidor na API Brevo.', [
            'http_code' => $httpCode,
        ]);
    } else {
        brevoLog('WARN', 'Resposta inesperada da API Brevo.', [
            'http_code' => $httpCode,
            'body_preview' => mb_substr((string) $resposta, 0, 200),
        ]);
    }

    return [
        'ok' => false,
        'message_id' => null,
        'erro' => $mensagemErro,
    ];
}