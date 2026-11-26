<?php

require_once __DIR__ . '/validacao.php';

function gymflowCsrfCadastro(string $modulo): string {

    $chave = 'csrf_cadastro_' . $modulo;

    if (
        !is_string($_SESSION[$chave] ?? null) ||
        $_SESSION[$chave] === ''
    ) {
        $_SESSION[$chave] = bin2hex(random_bytes(32));
    }

    $token = $_SESSION[$chave];

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {

        if (
            !is_string($_POST['csrf_cadastro'] ?? null) ||
            !hash_equals($token, $_POST['csrf_cadastro'])
        ) {
            http_response_code(403);
            exit('Formulario expirado. Volte e atualize a pagina.');
        }

        foreach ($_POST as $v) {
            if (!is_string($v)) {
                http_response_code(400);
                exit('Dados invalidos.');
            }
        }
    }

    return $token;
}

function gymflowLimitesCadastro(
    array $d,
    array $limites,
    array $obrigatorios
): ?string {

    foreach ($limites as $campo => $max) {

        $v = $d[$campo] ?? '';

        if (
            !is_string($v) ||
            preg_match('//u', $v) !== 1 ||
            preg_match('/[\x00-\x1F\x7F]/', $v) ||
            preg_match_all('/./us', $v) > $max ||
            (
                in_array($campo, $obrigatorios, true) &&
                trim($v) === ''
            )
        ) {
            return "Confira o campo $campo (limite: $max caracteres).";
        }
    }

    return null;
}

function gymflowTelefoneCadastro(string $v): bool {

    return $v === '' || (
        preg_match('/^[0-9() .-]+$/D', $v) &&
        in_array(
            strlen(preg_replace('/\D/', '', $v)),
            [10, 11],
            true
        )
    );
}

function gymflowErroFuncionario(
    array $d,
    $confirmacao,
    bool $edicao
): ?string {

    $erro = gymflowLimitesCadastro(
        $d,
        [
            'nome' => 100,
            'email' => 100,
            'telefone' => 15,
            'endereco' => 1000
        ],
        ['nome', 'email']
    );

    if ($erro) return $erro;

    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        return 'Informe um e-mail valido.';
    }

    if (!gymflowTelefoneCadastro($d['telefone'])) {
        return 'Informe um telefone com DDD.';
    }

    if (
        !in_array(
            $d['role'],
            ['Admin', 'Professor', 'Recepcao'],
            true
        ) ||
        $d['id_filial'] <= 0
    ) {
        return 'Selecione cargo e filial validos.';
    }

    return gymflowErroNovaSenha(
        $d['senha'],
        $confirmacao,
        $edicao
    );
}

function gymflowErroPlano(array $d): ?string {

    $erro = gymflowLimitesCadastro(
        $d,
        [
            'nome' => 100,
            'categoria' => 50,
            'duracao' => 20
        ],
        ['nome', 'categoria', 'duracao']
    );

    if ($erro) return $erro;

    if (!preg_match(
        '/^\d{1,8}(?:\.\d{1,2})?$/D',
        $d['valor']
    )) {
        return 'Informe um valor de 0 a 99999999,99 com ate duas casas decimais.';
    }

    if (!in_array(
        $d['duracao'],
        ['1 Mês', '3 Meses', '6 Meses', '1 Ano'],
        true
    )) {
        return 'Selecione uma duracao valida.';
    }

    return null;
}

function gymflowErroFilial(array $d): ?string {

    $erro = gymflowLimitesCadastro(
        $d,
        [
            'nome' => 100,
            'cnpj' => 18,
            'telefone' => 15,
            'endereco' => 1000,
            'numero' => 20,
            'complemento' => 100,
            'email' => 100,
            'responsavel' => 100
        ],
        ['nome', 'cnpj', 'responsavel']
    );

    if ($erro) return $erro;

    if (
        $d['email'] !== '' &&
        !filter_var($d['email'], FILTER_VALIDATE_EMAIL)
    ) {
        return 'Informe um e-mail valido.';
    }

    if (!gymflowTelefoneCadastro($d['telefone'])) {
        return 'Informe um telefone com DDD.';
    }

    if (
        !preg_match('/^[0-9A-Za-z.\/-]+$/D', $d['cnpj']) ||
        !preg_match(
            '/^[A-Za-z0-9]{12}[0-9]{2}$/D',
            preg_replace('/[.\/-]/', '', $d['cnpj'])
        )
    ) {
        return 'Confira o formato do CNPJ.';
    }

    return null;
}