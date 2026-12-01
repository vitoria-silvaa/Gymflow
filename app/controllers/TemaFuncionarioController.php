<?php
// Troca individual de tema dos perfis Professor e Recepcao.
require_once __DIR__ . '/../../config/sessao.php';
verificarRole(['Professor', 'Recepcao']);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método não permitido.');
}

$tokenSessao = $_SESSION['tema_funcionario_csrf'] ?? '';
$tokenFormulario = $_POST['csrf_token'] ?? '';
if (!is_string($tokenSessao) || !is_string($tokenFormulario) ||
    $tokenSessao === '' || !hash_equals($tokenSessao, $tokenFormulario)) {
    http_response_code(403);
    exit('Solicitação inválida.');
}

$tema = $_POST['tema'] ?? '';
if (!in_array($tema, ['light', 'dark'], true)) {
    http_response_code(400);
    exit('Tema inválido.');
}

try {
    require_once __DIR__ . '/../models/Database.php';
    require_once __DIR__ . '/../models/IdentidadeInstitucional.php';

    // Reconstrói a URL de retorno usando somente rotas locais permitidas.
    $retorno = $_POST['retorno'] ?? '';
    $partes = is_string($retorno) ? parse_url($retorno) : false;
    $query = [];
    if (is_array($partes)) {
        parse_str($partes['query'] ?? '', $query);
    }
    $controlador = is_array($partes) ? ($partes['path'] ?? '') : '';
    $destino = retornoTemaPainelInterno($_SESSION['usuario_role'], $controlador, $query);

    salvarTemaPainelInterno($pdo, $tema);
} catch (Throwable $e) {
    error_log('[GymFlow][TemaFuncionario] ' . $e->getMessage());
    http_response_code(500);
    exit('Não foi possível alterar o tema. Tente novamente.');
}

header('Location: ' . BASE_URL . '/app/controllers/' . $destino, true, 303);
exit;
