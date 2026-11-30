<?php
// app/controllers/FluxoCaixaController.php

require_once __DIR__ . '/../../config/sessao.php';

verificarRole(['Admin', 'Financeiro']);

$acao = $_GET['acao'] ?? 'listar';

// Valida as datas recebidas pelos filtros
function validarDataFluxo(mixed $valor, string $formato): bool
{
    if (!is_string($valor)) {
        return false;
    }

    $data = DateTimeImmutable::createFromFormat(
        '!' . $formato,
        $valor
    );

    return $data !== false
        && $data->format($formato) === $valor;
}


// Listar fluxo de caixa
if ($acao === 'listar') {

    $fuso = new DateTimeZone('America/Sao_Paulo');
    $hoje = new DateTimeImmutable('now', $fuso);

    $periodoAtual = $_GET['periodo'] ?? 'mensal';

    $periodosPermitidos = [
        'diario',
        'mensal',
        'personalizado',
        'todos'
    ];

    if (!in_array($periodoAtual, $periodosPermitidos, true)) {
        $periodoAtual = 'mensal';
    }

    // Datas padrão
    $diaSelecionado = $hoje->format('Y-m-d');
    $mesSelecionado = $hoje->format('Y-m');

    $dataInicio = $hoje->format('Y-m-01');
    $dataFim = $hoje->format('Y-m-d');

    $inicioConsulta = null;
    $fimConsulta = null;

    $erroFiltro = '';
    $periodoDescricao = '';

    $meses = [
        1 => 'Janeiro',
        2 => 'Fevereiro',
        3 => 'Março',
        4 => 'Abril',
        5 => 'Maio',
        6 => 'Junho',
        7 => 'Julho',
        8 => 'Agosto',
        9 => 'Setembro',
        10 => 'Outubro',
        11 => 'Novembro',
        12 => 'Dezembro'
    ];


    // Consulta diária
    if ($periodoAtual === 'diario') {

        $dia = $_GET['dia'] ?? $diaSelecionado;

        if (validarDataFluxo($dia, 'Y-m-d')) {
            $diaSelecionado = $dia;
        } else {
            $erroFiltro = 'Data inválida.';
        }

        $data = new DateTimeImmutable(
            $diaSelecionado,
            $fuso
        );

        $inicioConsulta = $data->format('Y-m-d');

        $fimConsulta = $data
            ->modify('+1 day')
            ->format('Y-m-d');

        $periodoDescricao = $data->format('d/m/Y');
    }


    // Consulta mensal
    elseif ($periodoAtual === 'mensal') {

        $mes = $_GET['mes'] ?? $mesSelecionado;

        if (validarDataFluxo($mes, 'Y-m')) {
            $mesSelecionado = $mes;
        } else {
            $erroFiltro = 'Mês inválido.';
        }

        $data = new DateTimeImmutable(
            $mesSelecionado . '-01',
            $fuso
        );

        $inicioConsulta = $data->format('Y-m-d');

        $fimConsulta = $data
            ->modify('+1 month')
            ->format('Y-m-d');

        $periodoDescricao =
            $meses[(int) $data->format('n')]
            . ' de '
            . $data->format('Y');
    }


    // Consulta personalizada
    elseif ($periodoAtual === 'personalizado') {

        $inicio = $_GET['data_inicio'] ?? $dataInicio;
        $fim = $_GET['data_fim'] ?? $dataFim;

        if (
            validarDataFluxo($inicio, 'Y-m-d') &&
            validarDataFluxo($fim, 'Y-m-d') &&
            $inicio <= $fim
        ) {
            $dataInicio = $inicio;
            $dataFim = $fim;
        } else {
            $erroFiltro = 'Intervalo de datas inválido. Foi utilizado o período padrão.';
        }

        $inicioConsulta = $dataInicio;

        $fimConsulta = (new DateTimeImmutable(
            $dataFim,
            $fuso
        ))
            ->modify('+1 day')
            ->format('Y-m-d');

        $periodoDescricao =
            date('d/m/Y', strtotime($dataInicio))
            . ' a '
            . date('d/m/Y', strtotime($dataFim));
    }


    // Todo o histórico
    else {

        $periodoDescricao = 'Todo o histórico';
    }


    // Executa o Model
    $operacao = 'listar_fluxo';

    require __DIR__ . '/../models/FluxoCaixa.php';

    // Carrega a View
    $tituloPagina = "Fluxo de Caixa";

    require __DIR__ . '/../views/fluxo_caixa/index.php';

    exit;
}


// Lançar custo
if ($acao === 'lancar') {

    $tituloPagina = "Lançar custo";

    require_once __DIR__ . '/../models/Database.php';

    $company_id = (int) ($_SESSION['company_id'] ?? 0);

    $stmtFiliais = $pdo->prepare("
        SELECT id, nome
        FROM filiais
        WHERE company_id = ?
            AND ativo = 1
        ORDER BY nome ASC
    ");
    $stmtFiliais->execute([$company_id]);
    $filiais = $stmtFiliais->fetchAll(PDO::FETCH_ASSOC);

    if (
        !isset($_SESSION['fluxo_caixa_csrf']) ||
        !is_string($_SESSION['fluxo_caixa_csrf']) ||
        $_SESSION['fluxo_caixa_csrf'] === ''
    ) {
        $_SESSION['fluxo_caixa_csrf'] = bin2hex(random_bytes(32));
    }

    require __DIR__ . '/../views/fluxo_caixa/lancar.php';

    exit;
}


// Confirmar lançamento
if ($acao === 'confirmar_lancamento') {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Método não permitido.');
    }

    $tokenRecebido = $_POST['csrf_token'] ?? '';
    $tokenSessao = $_SESSION['fluxo_caixa_csrf'] ?? '';

    if (
        !is_string($tokenRecebido) ||
        !is_string($tokenSessao) ||
        $tokenSessao === '' ||
        !hash_equals($tokenSessao, $tokenRecebido)
    ) {
        http_response_code(403);
        exit('Ação não autorizada. Token de validação inválido ou expirado.');
    }

    $descricao = trim((string) ($_POST['descricao'] ?? ''));
    $categoria = trim((string) ($_POST['categoria'] ?? ''));
    $valorRaw = str_replace(',', '.', trim((string) ($_POST['valor'] ?? '')));
    $valor = is_numeric($valorRaw) ? (float) $valorRaw : 0.0;
    $data = trim((string) ($_POST['data'] ?? ''));
    $filial_id_recebida = (int) ($_POST['filial_id'] ?? 0);

    if (
        $descricao === '' ||
        $categoria === '' ||
        $valor <= 0 ||
        $data === '' ||
        !validarDataFluxo($data, 'Y-m-d')
    ) {
        header(
            "Location: " . BASE_URL .
            "/app/controllers/FluxoCaixaController.php?acao=lancar&erro=campos"
        );

        exit;
    }

    require_once __DIR__ . '/../models/Database.php';

    $company_id = (int) ($_SESSION['company_id'] ?? 0);
    if ($company_id <= 0) {
        http_response_code(403);
        exit('Acesso negado. Academia não identificada.');
    }

    // Valida se a filial recebida pertence à empresa do usuário, está ativa e pode ser acessada pelo perfil
    $stmtCheckFilial = $pdo->prepare("
        SELECT id
        FROM filiais
        WHERE id = ?
          AND company_id = ?
          AND ativo = 1
        LIMIT 1
    ");
    $stmtCheckFilial->execute([$filial_id_recebida, $company_id]);
    $filialValida = (int) ($stmtCheckFilial->fetchColumn() ?: 0);

    // Se o perfil/sessão possuir restrição de filial específica, deve corresponder
    $sessaoFilialId = (int) ($_SESSION['filial_id'] ?? 0);
    if ($sessaoFilialId > 0 && $filialValida !== $sessaoFilialId) {
        $filialValida = 0;
    }

    if ($filialValida <= 0) {
        header(
            "Location: " . BASE_URL .
            "/app/controllers/FluxoCaixaController.php?acao=lancar&erro=filial_invalida"
        );

        exit;
    }

    $filial_id = $filialValida;
    $operacao = 'criar_custo';

    require __DIR__ . '/../models/FluxoCaixa.php';

    if (!empty($sucessoOperacao)) {
        header(
            "Location: " . BASE_URL .
            "/app/controllers/FluxoCaixaController.php?sucesso=lancado"
        );
    } else {
        header(
            "Location: " . BASE_URL .
            "/app/controllers/FluxoCaixaController.php?acao=lancar&erro=falha_salvar"
        );
    }

    exit;
}
