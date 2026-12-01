<?php
/**
 * Configuração da API Brevo para envio de e-mails transacionais.
 *
 * COPIE este arquivo como brevo.local.php e preencha com suas credenciais.
 * O arquivo brevo.local.php NÃO deve ser versionado no Git.
 *
 * Para obter sua chave de API:
 * 1. Acesse https://app.brevo.com/
 * 2. Vá em SMTP & API > API Keys
 * 3. Gere uma nova chave v3
 *
 * O remetente deve estar autorizado em:
 * SMTP & API > Senders & IP > Add a sender
 */

return [
    // Chave de API v3 da Brevo (começa com xkeysib-)
    'api_key' => 'SUA_CHAVE_API_AQUI',

    // E-mail do remetente autorizado na Brevo
    'sender_email' => 'noreply@seudominio.com',

    // Nome do remetente exibido no e-mail
    'sender_name' => 'GymFlow',
];