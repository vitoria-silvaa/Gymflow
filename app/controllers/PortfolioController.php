
<?php
// ========================================
// GYMFLOW - PORTFOLIO CONTROLLER
// app/controllers/PortfolioController.php
// ========================================

require_once __DIR__ . '/../../config/sessao.php';

// ========================================
// CONTROLE DE ACESSO
// ========================================

// Somente administradores podem gerenciar
// o Site / Portfólio.
verificarRole(['Admin']);

// ========================================
// IDENTIFICAÇÃO DA EMPRESA (MULTI-TENANT)
// ========================================

// A empresa deve obrigatoriamente vir da
// sessão autenticada.
//
// Nunca utilizar $_GET, $_POST ou um ID
// padrão para definir a empresa do Admin.

$company_id = filter_var(
    $_SESSION['company_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (
    $company_id === false ||
    $company_id === null ||
    $company_id <= 0
) {
    http_response_code(403);

    exit('Acesso negado. Não foi possível identificar ' .
        'a academia associada à sua sessão.');
}

// ========================================
// CONFIGURAÇÕES GERAIS
// ========================================

$tituloPagina = "Site / Portfólio";

$acao = $_GET['acao'] ?? 'index';

$urlController = BASE_URL .
    '/app/controllers/PortfolioController.php';

// ========================================
// SALVAR ALTERAÇÕES
// ========================================

if ($acao === 'salvar_destaque') {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit;
    }

    $token = $_POST['destaque_token'] ?? '';

    if (
        !is_string($token) ||
        empty($_SESSION['portfolio_destaque_token']) ||
        !hash_equals(
            $_SESSION['portfolio_destaque_token'],
            $token
        )
    ) {
        http_response_code(403);
        exit('Solicitacao invalida.');
    }

    require_once __DIR__ . '/../models/PortfolioDestaque.php';

    $planoId = filter_var(
        $_POST['plano_destaque'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0]]
    );

    $statusDestaque = 'erro';

    try {

        if ($planoId === false) {
            throw new RuntimeException('Plano invalido.');
        }

        // Consulta os planos da empresa sem alterar o banco.

        $operacao = 'buscar_admin';

        require __DIR__ . '/../models/Portfolio.php';

        if (!empty($erroModel)) {
            throw new RuntimeException($erroModel);
        }

        $idsPermitidos = array_map(
            'intval',
            array_column($planos ?? [], 'id')
        );

        if (
            $planoId !== 0 &&
            !in_array($planoId, $idsPermitidos, true)
        ) {
            throw new RuntimeException(
                'Plano nao pertence a esta academia.'
            );
        }

        portfolioSalvarDestaque(
            (int) $company_id,
            $planoId
        );

        $statusDestaque = 'sucesso';

    } catch (Throwable $e) {

        error_log(
            '[GymFlow][Destaque] ' . $e->getMessage()
        );
    }

    header(
        'Location: ' . $urlController .
        '?destaque=' . $statusDestaque
    );

    exit;
}

if ($acao === 'salvar') {

    // Impede salvar utilizando GET.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');

        exit('Método não permitido.');
    }

    $tokenRecebido = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $tokenSessao = $_SESSION['portfolio_csrf'] ?? '';

    if (
        !is_string($tokenRecebido) ||
        !is_string($tokenSessao) ||
        $tokenSessao === '' ||
        !hash_equals($tokenSessao, $tokenRecebido)
    ) {
        http_response_code(403);
        exit('Ação não autorizada. Token de validação inválido ou expirado. Atualize a página e tente novamente.');
    }

    // A empresa continua sendo exclusivamente
    // aquela identificada na sessão.
    $operacao = 'salvar';

    $dadosPost = $_POST;
    $dadosFiles = $_FILES;

    require __DIR__ . '/../models/Portfolio.php';

    if (!empty($erroModel)) {

        error_log(
            '[GymFlow][Portfolio] Falha ao salvar ' .
                'configurações da empresa ' .
                $company_id . ': ' .
                $erroModel
        );

        header(
            'Location: ' .
                $urlController .
                '?status=erro'
        );

        exit;
    }

    header(
        'Location: ' .
            $urlController .
            '?status=sucesso'
    );

    exit;
}

// ========================================
// EXIBIR PAINEL ADMINISTRATIVO
// ========================================

if (
    $acao === 'index' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {

    $operacao = 'buscar_admin';

    require __DIR__ . '/../models/Portfolio.php';

    if (!empty($erroModel)) {

        error_log(
            '[GymFlow][Portfolio] Falha ao consultar ' .
                'configurações da empresa ' .
                $company_id . ': ' .
                $erroModel
        );

        http_response_code(500);

        exit('Não foi possível carregar as configurações ' .
            'do site. Tente novamente.');
    }

    if (
        !isset($_SESSION['portfolio_csrf']) ||
        !is_string($_SESSION['portfolio_csrf']) ||
        $_SESSION['portfolio_csrf'] === ''
    ) {
        $_SESSION['portfolio_csrf'] = bin2hex(random_bytes(32));
    }

    require __DIR__ . '/../views/portfolio/index.php';

    exit;
}

// ========================================
// AÇÃO NÃO RECONHECIDA
// ========================================

http_response_code(404);

exit('Ação não encontrada.');
