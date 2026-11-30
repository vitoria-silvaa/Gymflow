<?php
// app/controllers/FuncionarioController.php

require_once __DIR__ . '/../../config/sessao.php';
require_once __DIR__ . '/../helpers/validacao.php';

verificarRole(['Admin']);

$baseUrl = BASE_URL . '/app/controllers/FuncionarioController.php';
$acao = $_GET['acao'] ?? 'listar';

/* 1. LISTAR FUNCIONÁRIOS */

if ($acao === 'listar') {

    $nome_busca = trim($_GET['nome_busca'] ?? '');
    $role_busca = trim($_GET['role_busca'] ?? '');

    $operacao = 'listar';

    require __DIR__ . '/../models/Funcionario.php';
    require __DIR__ . '/../views/funcionarios/index.php';
}

/* 2. CADASTRAR FUNCIONÁRIO */

elseif ($acao === 'cadastrar') {

    $erro = '';
    $dados = [];

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {

        $dados = [
            'nome' => trim($_POST['nome'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'telefone' => trim($_POST['telefone'] ?? ''),
            'endereco' => trim($_POST['endereco'] ?? ''),
            'senha' => $_POST['senha'] ?? '',
            'role' => $_POST['role'] ?? '',
            'id_filial' => (int) ($_POST['id_filial'] ?? 0)
        ];

        if (
            empty($dados['nome']) ||
            empty($dados['email']) ||
            empty($dados['senha']) ||
            empty($dados['role']) ||
            $dados['id_filial'] <= 0
        ) {

            $erro = 'Por favor, preencha todos os campos obrigatórios (*).';

        } elseif (!filter_var(
            $dados['email'],
            FILTER_VALIDATE_EMAIL
        )) {

            $erro = 'Informe um e-mail válido.';

        } elseif (
            ($erroSenha = gymflowErroNovaSenha(
                $dados['senha'],
                $_POST['confirmar_senha'] ?? ''
            )) !== null
        ) {

            $erro = $erroSenha;

        } else {

            $operacao = 'cadastrar';

            require __DIR__ . '/../models/Funcionario.php';

            if (empty($erroModel)) {

                header("Location: $baseUrl?acao=listar");
                exit;
            }

            $erro = $erroModel;
        }
    }

    $statusFiltro = 'Ativa';
    $operacao = 'listar';

    require __DIR__ . '/../models/Filial.php';
    require __DIR__ . '/../views/funcionarios/cadastrar.php';
}

/* 3. EDITAR FUNCIONÁRIO */

elseif ($acao === 'editar') {

    $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

    if ($id <= 0) {

        header("Location: $baseUrl?acao=listar");
        exit;
    }

    $operacao = 'buscar';

    require __DIR__ . '/../models/Funcionario.php';

    if (!$funcionario) {

        header("Location: $baseUrl?acao=listar");
        exit;
    }

    $erro = '';

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {

        $dados = [
            'nome' => trim($_POST['nome'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'telefone' => trim($_POST['telefone'] ?? ''),
            'endereco' => trim($_POST['endereco'] ?? ''),
            'senha' => $_POST['senha'] ?? '',
            'role' => $_POST['role'] ?? '',
            'id_filial' => (int) ($_POST['id_filial'] ?? 0)
        ];

        $confirmacaoSenha = $_POST['confirmar_senha'] ?? '';

        if (
            empty($dados['nome']) ||
            empty($dados['email']) ||
            empty($dados['role']) ||
            $dados['id_filial'] <= 0
        ) {

            $erro = 'Por favor, preencha todos os campos obrigatórios (*).';

        } elseif (!filter_var(
            $dados['email'],
            FILTER_VALIDATE_EMAIL
        )) {

            $erro = 'Informe um e-mail válido.';

        } elseif (
            (
                $dados['senha'] !== '' ||
                $confirmacaoSenha !== ''
            ) &&
            ($erroSenha = gymflowErroNovaSenha(
                $dados['senha'],
                $confirmacaoSenha
            )) !== null
        ) {

            $erro = $erroSenha;

        } else {

            $operacao = 'atualizar';

            require __DIR__ . '/../models/Funcionario.php';

            if (empty($erroModel)) {

                header("Location: $baseUrl?acao=visualizar&id=$id");
                exit;
            }

            $erro = $erroModel;
        }
    }

    $operacao = 'buscar';

    require __DIR__ . '/../models/Funcionario.php';

    $statusFiltro = 'Ativa';
    $operacao = 'listar';

    require __DIR__ . '/../models/Filial.php';
    require __DIR__ . '/../views/funcionarios/editar.php';
}

/* 4. VISUALIZAR FUNCIONÁRIO */

elseif ($acao === 'visualizar') {

    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {

        header("Location: $baseUrl?acao=listar");
        exit;
    }

    $operacao = 'buscar';

    require __DIR__ . '/../models/Funcionario.php';

    if (!$funcionario) {

        header("Location: $baseUrl?acao=listar");
        exit;
    }

    require __DIR__ . '/../views/funcionarios/visualizar.php';

} else {

    header("Location: $baseUrl?acao=listar");
    exit;
}