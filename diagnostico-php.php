<?php
/**
 * Script de diagnóstico PHP
 * Execute: php diagnostico-php.php
 */

echo "=== DIAGNÓSTICO PHP - XAMPP ===\n\n";

// 1. Versão do PHP
echo "[1] Versão do PHP:\n";
echo "    " . PHP_VERSION . "\n\n";

// 2. Caminho do php.ini carregado
echo "[2] php.ini carregado:\n";
$phpIni = php_ini_loaded_file();
echo "    " . ($phpIni ?: "NENHUM php.ini carregado!") . "\n\n";

// 3. Arquivos php.ini adicionais
echo "[3] Arquivos php.ini adicionais:\n";
$additionalInis = php_ini_scanned_files();
if ($additionalInis) {
    $files = explode(',', $additionalInis);
    foreach ($files as $file) {
        echo "    " . trim($file) . "\n";
    }
} else {
    echo "    Nenhum arquivo adicional\n";
}
echo "\n";

// 4. Extensões carregadas
echo "[4] Extensão cURL está carregada?\n";
if (extension_loaded('curl')) {
    echo "    SIM - cURL está disponível!\n";
    $curlVersion = curl_version();
    echo "    Versão: " . $curlVersion['version'] . "\n";
} else {
    echo "    NÃO - cURL NÃO está carregado!\n";
}
echo "\n";

// 5. Verificar se o arquivo DLL existe
echo "[5] Verificando arquivo DLL do cURL:\n";
$phpDir = dirname(PHP_BINARY);
$curlDll = $phpDir . DIRECTORY_SEPARATOR . 'ext' . DIRECTORY_SEPARATOR . 'php_curl.dll';
if (file_exists($curlDll)) {
    echo "    EXISTE: " . $curlDll . "\n";
} else {
    echo "    NÃO ENCONTRADO: " . $curlDll . "\n";
}
echo "\n";

// 6. Caminho do executável PHP
echo "[6] Caminho do PHP:\n";
echo "    " . PHP_BINARY . "\n\n";

// 7. Lista de extensões carregadas (filtrada)
echo "[7] Extensões relacionadas a HTTP/SSL:\n";
$extensions = get_loaded_extensions();
$relevantExtensions = ['curl', 'openssl', 'mbstring', 'soap', 'xmlrpc'];
foreach ($extensions as $ext) {
    if (in_array(strtolower($ext), $relevantExtensions)) {
        echo "    ✓ " . $ext . "\n";
    }
}
echo "\n";

// 8. Instrução final
echo "=== INSTRUÇÕES ===\n";
if (!extension_loaded('curl')) {
    echo "O cURL NÃO está carregado. Para corrigir:\n\n";
    echo "1. Abra o arquivo: " . ($phpIni ?: "SEM PHP.INI CARREGADO") . "\n";
    echo "2. Procure por: ;extension=curl\n";
    echo "3. Remova o ; para ficar: extension=curl\n";
    echo "4. Salve o arquivo\n";
    echo "5. Feche e reabra o XAMPP Control Panel\n";
    echo "6. Clique em Stop no Apache\n";
    echo "7. Aguarde 3 segundos\n";
    echo "8. Clique em Start no Apache\n";
} else {
    echo "O cURL está funcionando! Execute o teste da Brevo:\n";
    echo "php test-brevo.php seu@email.com\n";
}
echo "\n";