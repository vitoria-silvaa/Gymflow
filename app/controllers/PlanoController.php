<?php
// app/controllers/PlanoController.php


require_once __DIR__ . '/../../config/sessao.php';

// Apenas funcionários autorizados gerenciam planos
verificarRole(['Admin', 'Recepcao']);

$company_id = (int) ($_SESSION['company_id'] ?? 0);
if ($company_id <= 0) {
    http_response_code(403);
    exit('Acesso negado. Academia não identificada.');
}

require_once __DIR__ . '/../helpers/validacao-cadastros.php';
$csrfCadastro = gymflowCsrfCadastro('planos');

$baseUrl = BASE_URL . '/app/controllers/PlanoController.php';
$acao = $_GET['acao'] ?? 'listar';

/* LISTAR PLANOS */
if ($acao === 'listar') {
    $operacao = 'listar';
    require __DIR__ . '/../models/Plano.php';

    /** @var array $planos */
    require __DIR__ . '/../views/planos/index.php';
}

/* CADASTRAR PLANO */
elseif ($acao === 'cadastrar') {
    $erro = '';

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $dados = [];
        $dados['nome'] = trim($_POST['nome'] ?? '');
        $dados['categoria'] = trim($_POST['categoria'] ?? '');
        $dados['valor'] = trim($_POST['valor'] ?? '');
        $dados['duracao'] = $_POST['duracao'] ?? '';
        $dados['company_id'] = $company_id;

        $dados['valor'] = str_replace(',', '.', $dados['valor']);

        if (($erro = gymflowErroPlano($dados)) === null) {
            $operacao = 'cadastrar';
            require __DIR__ . '/../models/Plano.php';

            if (empty($erroModel)) {
                header("Location: $baseUrl?acao=listar");
                exit;
            }
            $erro = $erroModel;
        }
    }

    require __DIR__ . '/../views/planos/cadastrar.php';
}

/* EDITAR PLANO */
elseif ($acao === 'editar') {
    $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

    if ($id <= 0) {
        header("Location: $baseUrl?acao=listar");
        exit;
    }

    $operacao = 'buscar';
    require __DIR__ . '/../models/Plano.php';

    /** @var array|false $plano */
    if (!$plano) {
        header("Location: $baseUrl?acao=listar");
        exit;
    }

    $erro = '';

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $dados = [];
        $dados['nome'] = trim($_POST['nome'] ?? '');
        $dados['categoria'] = trim($_POST['categoria'] ?? '');
        $dados['valor'] = trim($_POST['valor'] ?? '');
        $dados['duracao'] = $_POST['duracao'] ?? '';

        $dados['valor'] = str_replace(',', '.', $dados['valor']);

        if (($erro = gymflowErroPlano($dados)) === null) {
            $operacao = 'atualizar';
            require __DIR__ . '/../models/Plano.php';

            if (empty($erroModel)) {
                header("Location: $baseUrl?acao=listar");
                exit;
            }
            $erro = $erroModel;
        }

        // Recarrega dados atuais do plano
        $operacao = 'buscar';
        require __DIR__ . '/../models/Plano.php';
    }

    require __DIR__ . '/../views/planos/editar.php';
}

else {
    header("Location: $baseUrl?acao=listar");
    exit;
}
