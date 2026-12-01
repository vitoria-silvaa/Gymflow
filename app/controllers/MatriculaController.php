<?php
// app/controllers/MatriculaController.php

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/../../config/sessao.php';
require_once __DIR__ . '/../../config/conexao.php';
require_once __DIR__ . '/../models/Database.php';
require_once __DIR__ . '/../models/Matricula.php';
require_once __DIR__ . '/../helpers/validacao.php';

$baseUrl = BASE_URL .
    '/app/controllers/MatriculaController.php';

$urlAlunos = BASE_URL .
    '/app/controllers/AlunoController.php?acao=listar';

$urlCrm = BASE_URL .
    '/app/controllers/CrmController.php';

$interno = ($_GET['modo'] ?? '') === 'interno';

$roleMatricula = '';
$usuarioMatricula = 0;
$empresaInterna = 0;

if ($interno) {

    verificarRole(['Admin', 'Recepcao']);

    $roleMatricula = $_SESSION['usuario_role'];
    $usuarioMatricula = (int) $_SESSION['usuario_id'];
    $empresaInterna = (int) $_SESSION['company_id'];
}

$identidade = $interno
    ? $empresaInterna . ':' .
        $usuarioMatricula . ':' .
        $roleMatricula
    : 'publico';

$chave = $interno
    ? 'matricula_interna'
    : 'matricula_manual';

$chaveResultado = $chave . '_resultado';

$leadIdAtual = 0;

$rota = static function (
    string $acao,
    array $extras = []
) use (
    $baseUrl,
    $interno,
    &$leadIdAtual
): string {

    $params = ['acao' => $acao];

    if ($interno) {

        $params['modo'] = 'interno';

        if (
            !empty($extras['novo']) &&
            $leadIdAtual > 0
        ) {
            $params['lead_id'] = $leadIdAtual;
        }
    }

    return $baseUrl . '?' . http_build_query(
        array_merge($params, $extras)
    );
};

function matriculaRedirecionar(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

function matriculaId($valor): int
{
    return is_scalar($valor)
        ? (int) filter_var(
            $valor,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        )
        : 0;
}

$acao = $_GET['acao'] ?? 'identificacao';

$requisicao = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (!in_array($requisicao, ['GET', 'POST'], true)) {
    http_response_code(405);
    exit('Operação não permitida.');
}

$post = $requisicao === 'POST';

if (!in_array(
    $acao,
    ['identificacao', 'verificacao', 'email_enviar_codigo', 'email_verificar', 'filial', 'pagamento', 'sucesso'],
    true
)) {
    matriculaRedirecionar($rota('identificacao'));
}

/* =========================================================
 * ENDPOINTS AJAX — VERIFICAÇÃO DE E-MAIL NA MATRÍCULA
 * Respondem JSON e nunca renderizam HTML.
 * ========================================================= */

if ($acao === 'email_enviar_codigo' || $acao === 'email_verificar') {

    header('Content-Type: application/json; charset=utf-8');

    // Somente POST é aceito nestes endpoints.
    if (!$post) {
        http_response_code(405);
        echo json_encode(['ok' => false, 'erro' => 'Método não permitido.']);
        exit;
    }

    // Validação CSRF.
    $csrfRecebido = $_POST['csrf'] ?? '';

    $dadosSessao = $_SESSION[$chave] ?? null;

    if (
        !is_array($dadosSessao) ||
        ($dadosSessao['identidade'] ?? '') !== $identidade ||
        ($interno && (int) ($dadosSessao['company_id'] ?? 0) !== $empresaInterna) ||
        empty($dadosSessao['csrf']) ||
        !is_string($csrfRecebido) ||
        !hash_equals((string) ($dadosSessao['csrf'] ?? ''), $csrfRecebido)
    ) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'erro' => 'Token de segurança inválido. Atualize a página.']);
        exit;
    }

    // Para enviar código: valida o e-mail informado no POST em tempo real,
    // sem exigir que identificacao_ok já esteja true na sessão.
    // Para verificar código: exige identificação concluída.
    if (empty($dadosSessao['identificacao_ok'])) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'erro' => 'Preencha os dados pessoais antes de verificar o e-mail.']);
        exit;
    }

    // O e-mail pode vir do POST (envio) ou da sessão (verificação).
    $emailSessao = trim((string) ($dadosSessao['email'] ?? ''));

    if ($emailSessao === '' || !filter_var($emailSessao, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'erro' => 'Informe um e-mail válido.']);
        exit;
    }

    /* ----- ENVIAR CÓDIGO ----- */

    if ($acao === 'email_enviar_codigo') {

        $agora = time();
        $ultimoEnvio = (int) ($_SESSION['mat_email_ultimo_envio'] ?? 0);
        $tentativasHora = (int) ($_SESSION['mat_email_tentativas_hora'] ?? 0);
        $janelaInicio = (int) ($_SESSION['mat_email_janela_inicio'] ?? 0);

        // Reseta janela de rate limiting a cada hora.
        if ($agora - $janelaInicio > 3600) {
            $tentativasHora = 0;
            $janelaInicio = $agora;
        }

        // Intervalo mínimo de 60 segundos entre envios.
        if ($agora - $ultimoEnvio < 60) {
            $espera = 60 - ($agora - $ultimoEnvio);
            http_response_code(429);
            echo json_encode([
                'ok' => false,
                'erro' => "Aguarde {$espera}s antes de solicitar um novo código.",
                'cooldown' => $espera
            ]);
            exit;
        }

        // Limite de 5 envios por hora.
        if ($tentativasHora >= 5) {
            http_response_code(429);
            echo json_encode([
                'ok' => false,
                'erro' => 'Limite de envios atingido. Tente novamente em alguns minutos.'
            ]);
            exit;
        }

        // Verifica rate limit adicional por IP antes de chamar a API externa.
        require_once __DIR__ . '/../helpers/brevo-email.php';

        $bloqueioIp = brevoVerificarRateLimitPorIp();

        if ($bloqueioIp !== null) {
            http_response_code(429);
            echo json_encode([
                'ok' => false,
                'erro' => $bloqueioIp['erro'],
                'cooldown' => $bloqueioIp['cooldown'] ?? 60,
            ]);
            exit;
        }

        // Gera código de 6 dígitos e armazena apenas o hash na sessão.
        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $codigoHash = password_hash($codigo, PASSWORD_BCRYPT, ['cost' => 10]);

        $_SESSION['mat_email_codigo_hash'] = $codigoHash;
        $_SESSION['mat_email_destino'] = $emailSessao;
        $_SESSION['mat_email_fluxo'] = $dadosSessao['csrf'];
        $_SESSION['mat_email_expira'] = $agora + 300; // 5 minutos
        $_SESSION['mat_email_tentativas_validacao'] = 0;
        $_SESSION['mat_email_ultimo_envio'] = $agora;
        $_SESSION['mat_email_tentativas_hora'] = $tentativasHora + 1;
        $_SESSION['mat_email_janela_inicio'] = $janelaInicio;

        // Monta corpo do e-mail em HTML e texto simples.
        $codigoHtml = htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8');

        $htmlBody = '<div style="font-family:Arial,sans-serif;background:#0b0b0b;color:#ffffff;padding:40px 20px;text-align:center;">'
            . '<div style="background:#151515;border-radius:12px;padding:30px;max-width:480px;margin:0 auto;">'
            . '<h2 style="margin:0 0 10px;color:#ffb000;">GymFlow</h2>'
            . '<p style="margin:0 0 20px;color:#c0c0c0;">Use este código para verificar seu e-mail:</p>'
            . '<div style="font-size:36px;font-weight:700;letter-spacing:8px;color:#ffb000;margin:20px 0;">'
            . $codigoHtml . '</div>'
            . '<p style="margin:20px 0 0;color:#999999;font-size:13px;">'
            . 'Este código expira em 5 minutos. Se você não solicitou, ignore este e-mail.</p>'
            . '</div></div>';

        $textBody = "Seu código de verificação GymFlow é: {$codigo}\n\nEste código expira em 5 minutos.";

        // Envia via API REST da Brevo (cURL).
        $resultado = brevoEnviarEmailTransacional(
            $emailSessao,
            'Código de verificação - GymFlow',
            $htmlBody,
            $textBody
        );

        if (!$resultado['ok']) {
            unset($_SESSION['mat_email_codigo_hash'], $_SESSION['mat_email_fluxo']);
            http_response_code(500);
            echo json_encode([
                'ok' => false,
                'erro' => $resultado['erro'] ?? 'Não foi possível enviar o código. Tente novamente.',
            ]);
            exit;
        }

        echo json_encode(['ok' => true]);
        exit;
    }

    /* ----- VERIFICAR CÓDIGO ----- */

    if ($acao === 'email_verificar') {

        $codigoInformado = trim($_POST['codigo'] ?? '');

        if ($codigoInformado === '' || !preg_match('/^[0-9]{6}$/', $codigoInformado)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'erro' => 'Informe um código válido de 6 dígitos.']);
            exit;
        }

        // Verifica se há hash de código pendente na sessão.
        if (empty($_SESSION['mat_email_codigo_hash'])) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'erro' => 'Nenhum código pendente. Solicite um novo.']);
            exit;
        }

        // Confere se o e-mail da sessão ainda corresponde.
        if (($_SESSION['mat_email_destino'] ?? '') !== $emailSessao ||
            ($_SESSION['mat_email_fluxo'] ?? '') !== $dadosSessao['csrf']) {
            unset(
                $_SESSION['mat_email_codigo_hash'],
                $_SESSION['mat_email_destino'],
                $_SESSION['mat_email_expira']
            );

            http_response_code(422);
            echo json_encode(['ok' => false, 'erro' => 'O e-mail foi alterado. Solicite um novo código.']);
            exit;
        }

        // Verifica expiração.
        if (time() > (int) ($_SESSION['mat_email_expira'] ?? 0)) {
            unset(
                $_SESSION['mat_email_codigo_hash'],
                $_SESSION['mat_email_destino'],
                $_SESSION['mat_email_expira']
            );

            http_response_code(422);
            echo json_encode(['ok' => false, 'erro' => 'Código expirado. Solicite um novo.']);
            exit;
        }

        // Limite de tentativas de validação: 5.
        $tentativasVal = (int) ($_SESSION['mat_email_tentativas_validacao'] ?? 0);
        $tentativasVal++;
        $_SESSION['mat_email_tentativas_validacao'] = $tentativasVal;

        if ($tentativasVal > 5) {
            unset(
                $_SESSION['mat_email_codigo_hash'],
                $_SESSION['mat_email_destino'],
                $_SESSION['mat_email_expira']
            );

            http_response_code(429);
            echo json_encode(['ok' => false, 'erro' => 'Muitas tentativas incorretas. Solicite um novo código.']);
            exit;
        }

        // Compara o código informado com o hash armazenado usando password_verify.
        if (!password_verify($codigoInformado, $_SESSION['mat_email_codigo_hash'])) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'erro' => 'Código incorreto.']);
            exit;
        }

        // Código válido: marca verificação como concluída.
        unset(
            $_SESSION['mat_email_codigo_hash'],
            $_SESSION['mat_email_destino'],
            $_SESSION['mat_email_expira'],
            $_SESSION['mat_email_tentativas_validacao']
        );

        $dadosSessao['verificacao_ok'] = true;
        $dadosSessao['email_verificado'] = $emailSessao;
        $_SESSION[$chave] = $dadosSessao;

        echo json_encode(['ok' => true]);
        exit;
    }
}

$erro = '';
$erros = [];
$dados = [];
$planos = [];
$filiais = [];
$plano = null;
$filial = null;
$existente = null;
$leadAtual = null;
$cobrancas = [];
$resultado = null;

$salvar = static function (
    array $estado
) use ($chave): void {

    $_SESSION[$chave] = $estado;
};

$novoInterno = static function (
    int $leadId = 0
) use (
    $empresaInterna,
    $identidade
): array {

    return [
        'company_id' => $empresaInterna,
        'identidade' => $identidade,
        'csrf' => bin2hex(random_bytes(32)),
        'plano_id' => 0,
        'filial_id' => 0,
        'cpf_consultado' => false,
        'lead_id' => $leadId
    ];
};

try {

    // Conclusão.

    if ($acao === 'sucesso') {

        $resultado = $_SESSION[$chaveResultado] ?? null;

        if (
            !$resultado ||
            ($resultado['identidade'] ?? '') !== $identidade
        ) {
            matriculaRedirecionar(
                $interno
                    ? $urlAlunos
                    : BASE_URL . '/index.php'
            );
        }

        $company_id = (int) $resultado['company_id'];

        $model = new MatriculaModel(
            $pdo,
            $company_id,
            $usuarioMatricula,
            $roleMatricula
        );

        if (
            $interno &&
            (
                $company_id !== $empresaInterna ||
                !$model->filial(
                    (int) $resultado['filial_id']
                )
            )
        ) {
            matriculaRedirecionar($urlAlunos);
        }

        $config = $interno
            ? []
            : $model->configuracao();

        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');

        $pagamentoConfirmado = false;
        $pixUrl = '';

        $demoArquivo = __DIR__ . '/../../config/pagamentos-demo.local.php';

        $demo = is_file($demoArquivo) &&
            (require $demoArquivo) === true;

        $chaveArquivo = __DIR__ . '/../../config/pix-demo.local.php';

        $chavePix = $demo && is_file($chaveArquivo)
            ? require $chaveArquivo
            : '';

        $stmt = $pdo->prepare("
            SELECT c.id, c.status, c.pago_em,
                   c.forma_pagamento,
                   u.id AS usuario_aluno

            FROM contas c

            JOIN matriculas m
                ON m.id = c.matricula_id
                AND m.aluno_id = c.aluno_id

            JOIN alunos a ON a.id = c.aluno_id

            JOIN filiais f ON f.id = m.filial_id

            JOIN filiais fa ON fa.id = a.filial_id
                AND fa.company_id = f.company_id

            JOIN planos p ON p.id = m.plano_id
                AND p.company_id = f.company_id

            JOIN users u ON u.aluno_id = a.id
                AND u.company_id = f.company_id
                AND u.role = 'Aluno'

            WHERE c.id = ?
                AND m.id = ?
                AND a.id = ?
                AND f.id = ?
                AND f.company_id = ?

            LIMIT 2
        ");

        $stmt->execute([
            (int) ($resultado['primeira_conta_id'] ?? 0),
            (int) $resultado['matricula_id'],
            (int) $resultado['aluno_id'],
            (int) $resultado['filial_id'],
            $company_id
        ]);

        $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($linhas) === 1) {

            $c = $linhas[0];

            $pagamentoConfirmado =
                $c['status'] === 'Pago' &&
                $c['pago_em'] !== null;

            if ($pagamentoConfirmado) {

                $resultado['metodo'] = $c['forma_pagamento'];

            } elseif (
                ($resultado['metodo_codigo'] ?? '') === 'pix' &&
                in_array(
                    $c['status'],
                    ['Aberto', 'Atrasado', 'Vencido'],
                    true
                ) &&
                $c['pago_em'] === null &&
                is_string($chavePix) &&
                preg_match('/^[a-f0-9]{64}$/D', $chavePix)
            ) {

                $dadosPix = implode('.', [
                    $company_id,
                    (int) $c['usuario_aluno'],
                    (int) $resultado['aluno_id'],
                    (int) $c['id'],
                    time() + 900
                ]);

                $tokenPix = $dadosPix . '.' .
                    hash_hmac('sha256', $dadosPix, $chavePix);

                $pixUrl = BASE_URL .
                    '/app/controllers/PixSimuladoController.php?token=' .
                    rawurlencode($tokenPix);
            }
        }

        require __DIR__ . '/../views/matricula/sucesso.php';

        exit;
    }

    // Iniciar matrícula interna ou vinda do CRM.

    if (
        $interno &&
        !$post &&
        $acao === 'identificacao' &&
        (
            ($_GET['novo'] ?? '') === '1' ||
            empty($_SESSION[$chave])
        )
    ) {

        unset(
            $_SESSION[$chave],
            $_SESSION[$chaveResultado]
        );

        $leadIdAtual = matriculaId(
            $_GET['lead_id'] ?? 0
        );

        $dados = $novoInterno($leadIdAtual);

        if ($leadIdAtual > 0) {

            $model = new MatriculaModel(
                $pdo,
                $empresaInterna,
                $usuarioMatricula,
                $roleMatricula
            );

            try {

                $leadAtual = $model->lead($leadIdAtual);

                $dados['nome'] = $leadAtual['nome'];

                $dados['telefone'] =
                    $leadAtual['telefone'];

                $dados['filial_id'] =
                    (int) $leadAtual['filial_id'];

            } catch (MatriculaErro $e) {

                $_SESSION['crm_flash'] = [
                    'erro' => $e->getMessage()
                ];

                matriculaRedirecionar($urlCrm);
            }
        }

        $salvar($dados);
    }

    // Iniciar matrícula pública.

    if (
        !$interno &&
        !$post &&
        $acao === 'identificacao' &&
        (
            isset($_GET['company_id']) ||
            isset($_GET['id'])
        )
    ) {

        $empresa = matriculaId(
            $_GET['company_id'] ?? $_GET['id']
        );

        if (!$empresa) {
            matriculaRedirecionar(BASE_URL . '/index.php');
        }

        unset(
            $_SESSION[$chave],
            $_SESSION[$chaveResultado]
        );

        $salvar([
            'company_id' => $empresa,
            'identidade' => $identidade,
            'plano_id' => matriculaId(
                $_GET['plano_id'] ?? 0
            ),
            'csrf' => bin2hex(random_bytes(32))
        ]);
    }

    $dados = $_SESSION[$chave] ?? null;

    if (
        !$dados ||
        ($dados['identidade'] ?? '') !== $identidade ||
        (
            $interno &&
            (int) $dados['company_id'] !== $empresaInterna
        )
    ) {

        unset($_SESSION[$chave]);

        $ultimo = $_SESSION[$chaveResultado] ?? null;

        if (
            $post &&
            $ultimo &&
            ($ultimo['identidade'] ?? '') === $identidade
        ) {
            matriculaRedirecionar($rota('sucesso'));
        }

        matriculaRedirecionar(
            $interno
                ? $urlAlunos
                : BASE_URL . '/index.php'
        );
    }

    $company_id = (int) $dados['company_id'];

    $model = new MatriculaModel(
        $pdo,
        $company_id,
        $usuarioMatricula,
        $roleMatricula
    );

    $config = $interno
        ? []
        : $model->configuracao();

    $csrf = $dados['csrf'];

    $metodos = $model->metodos();

    $leadIdAtual = $interno
        ? (int) ($dados['lead_id'] ?? 0)
        : 0;

    // Revalidar lead em todas as etapas.

    if ($leadIdAtual > 0) {

        try {

            $leadAtual = $model->lead($leadIdAtual);

            if (
                !empty($dados['cpf_consultado']) &&
                (int) ($dados['filial_id'] ?? 0) !==
                    (int) $leadAtual['filial_id']
            ) {
                throw new MatriculaErro(
                    'A unidade do lead foi alterada. Inicie a matrícula novamente.'
                );
            }

        } catch (MatriculaErro $e) {

            unset($_SESSION[$chave]);

            $_SESSION['crm_flash'] = [
                'erro' => $e->getMessage()
            ];

            matriculaRedirecionar($urlCrm);
        }
    }

    $postValido =
        $post &&
        is_string($_POST['csrf'] ?? null) &&
        hash_equals($csrf, $_POST['csrf']);

    if ($post && !$postValido) {

        $erro =
            'A sessão do formulário expirou. Atualize a página e tente novamente.';
    }

    if (!empty($dados['erro_flash'])) {

        $erro = $dados['erro_flash'];

        unset($dados['erro_flash']);

        $salvar($dados);
    }

    if (in_array($acao, ['verificacao', 'filial', 'pagamento'], true)) {

        if (empty($dados['identificacao_ok'])) {
            matriculaRedirecionar($rota('identificacao'));
        }

        $verificado = !empty($dados['verificacao_ok']) &&
            !empty($dados['email']) &&
            ($dados['email_verificado'] ?? '') === $dados['email'];

        if (!$verificado && $acao !== 'verificacao') {
            matriculaRedirecionar($rota('verificacao'));
        }

        if ($verificado && $acao === 'verificacao') {
            matriculaRedirecionar($rota('filial'));
        }
    }

    // Identificação.

    if ($acao === 'identificacao' && $postValido) {

        $operacao = MatriculaModel::texto(
            $_POST['operacao'] ?? 'identificar'
        );

        // Buscar CPF.

        if ($interno && $operacao === 'buscar_cpf') {

            $dados = $novoInterno($leadIdAtual);

            if ($leadAtual) {

                $dados['nome'] = $leadAtual['nome'];

                $dados['telefone'] =
                    $leadAtual['telefone'];

                $dados['filial_id'] =
                    (int) $leadAtual['filial_id'];
            }

            try {

                $cpf = MatriculaModel::normalizarCpf(
                    MatriculaModel::texto(
                        $_POST['cpf_busca'] ?? ''
                    )
                );

                $cadastro = $model->buscarAlunoCpf($cpf);

                $dados['cpf'] = $cpf;

                if ($cadastro) {

                    $cadastro = $model->validarAlunoExistente(
                        (int) $cadastro['id']
                    );

                    if (
                        $leadAtual &&
                        (int) $cadastro['filial_id'] !==
                            (int) $leadAtual['filial_id']
                    ) {
                        throw new MatriculaErro(
                            'O aluno pertence a uma unidade diferente da unidade do lead.'
                        );
                    }

                    $dados['aluno_existente_id'] =
                        (int) $cadastro['id'];

                    $dados['nome'] = $cadastro['nome'];

                    $dados['filial_id'] =
                        (int) $cadastro['filial_id'];
                }

                $dados['cpf_consultado'] = true;

            } catch (MatriculaErro $e) {

                $dados['erro_flash'] = $e->getMessage();
            }

            $salvar($dados);

            matriculaRedirecionar($rota('identificacao'));
        }

        // Reutilizar cadastro existente.

        if ($interno && $operacao === 'usar_existente') {

            try {

                $existente = $model->validarAlunoExistente(
                    (int) ($dados['aluno_existente_id'] ?? 0)
                );

                if (
                    $leadAtual &&
                    (int) $existente['filial_id'] !==
                        (int) $leadAtual['filial_id']
                ) {
                    throw new MatriculaErro(
                        'O aluno deve pertencer à unidade do lead.'
                    );
                }

                $dados['nome'] = $existente['nome'];

                $dados['filial_id'] =
                    (int) $existente['filial_id'];

                $dados['email'] = $existente['email_acesso'];
                $dados['identificacao_ok'] = true;
                $dados['csrf'] = bin2hex(random_bytes(32));

                unset(
                    $dados['verificacao_ok'],
                    $dados['email_verificado'],
                    $dados['oferta']
                );

                $salvar($dados);

                matriculaRedirecionar($rota('verificacao'));

            } catch (MatriculaErro $e) {

                $erro = $e->getMessage();
            }

        } elseif ($operacao === 'identificar') {

            if (
                $interno &&
                (
                    empty($dados['cpf_consultado']) ||
                    !empty($dados['aluno_existente_id'])
                )
            ) {

                $erro = 'Pesquise o CPF antes de continuar.';

            } else {

                $entrada = $_POST;

                if ($interno) {
                    $entrada['cpf'] = $dados['cpf'];
                }

                $entrada = MatriculaModel::validarIdentificacao(
                    $entrada,
                    $erros
                );

                $senha = $_POST['senha'] ?? '';
                $confirmacao = $_POST['confirmar_senha'] ?? '';
                $hash = $dados['senha_hash'] ?? '';

                $erroSenha = gymflowErroNovaSenha(
                    $senha,
                    $confirmacao,
                    is_string($hash) && $hash !== ''
                );

                if ($erroSenha !== null) {
                    $erros['senha'] = $erroSenha;
                    if ($erroSenha === 'As senhas não coincidem.') {
                        $erros['confirmar_senha'] = $erroSenha;
                    }
                } elseif ($senha !== '') {
                    $hash = password_hash($senha, PASSWORD_DEFAULT);
                }

                $dados = array_merge($dados, $entrada);

                unset(
                    $dados['identificacao_ok'],
                    $dados['oferta']
                );

                if (!$erros) {

                    try {

                        $model->validarCadastroNovo($entrada);

                        $dados['senha_hash'] = $hash;
                        $dados['identificacao_ok'] = true;
                        $dados['csrf'] = bin2hex(random_bytes(32));

                        unset(
                            $dados['verificacao_ok'],
                            $dados['email_verificado']
                        );

                        $salvar($dados);

                        matriculaRedirecionar($rota('verificacao'));

                    } catch (MatriculaErro $e) {

                        $erro = $e->getMessage();
                    }
                }

                $salvar($dados);
            }

        } else {

            $erro = 'Operação não autorizada.';
        }
    }

    // Revalidar aluno existente.

    if ($interno && !empty($dados['aluno_existente_id'])) {

        try {

            $existente = $model->validarAlunoExistente(
                (int) $dados['aluno_existente_id']
            );

            if (
                $leadAtual &&
                (int) $existente['filial_id'] !==
                    (int) $leadAtual['filial_id']
            ) {
                throw new MatriculaErro(
                    'A unidade do aluno não corresponde à do lead.'
                );
            }

            $dados['nome'] = $existente['nome'];

            $dados['filial_id'] =
                (int) $existente['filial_id'];

            $salvar($dados);

        } catch (MatriculaErro $e) {

            $dados = $novoInterno($leadIdAtual);

            if ($leadAtual) {

                $dados['nome'] = $leadAtual['nome'];

                $dados['telefone'] =
                    $leadAtual['telefone'];

                $dados['filial_id'] =
                    (int) $leadAtual['filial_id'];
            }

            $dados['erro_flash'] = $e->getMessage();

            $salvar($dados);

            matriculaRedirecionar($rota('identificacao'));
        }
    }

    // Unidade e plano.

    if ($acao === 'filial') {

        $planos = $model->planos();
        $filiais = $model->filiais();

        $filialObrigatoria = $leadAtual
            ? (int) $leadAtual['filial_id']
            : (
                $existente
                    ? (int) $existente['filial_id']
                    : 0
            );

        if ($filialObrigatoria) {

            $filiais = array_values(array_filter(
                $filiais,
                static fn($f) =>
                    (int) $f['id'] === $filialObrigatoria
            ));

            $dados['filial_id'] = $filialObrigatoria;

            $salvar($dados);
        }

        if ($postValido) {

            $planoEscolhido = matriculaId(
                $_POST['plano_id'] ?? 0
            );

            $filialEscolhida = matriculaId(
                $_POST['filial_id'] ?? 0
            );

            if (!in_array(
                $planoEscolhido,
                array_map('intval', array_column($planos, 'id')),
                true
            )) {
                $erros['plano_id'] =
                    'Selecione um plano disponível.';
            }

            if (!in_array(
                $filialEscolhida,
                array_map('intval', array_column($filiais, 'id')),
                true
            )) {
                $erros['filial_id'] =
                    'Selecione uma unidade autorizada.';
            }

            $dados['plano_id'] = $planoEscolhido;

            if (!isset($erros['filial_id'])) {
                $dados['filial_id'] = $filialEscolhida;
            }

            unset($dados['oferta']);

            $salvar($dados);

            if (!$erros) {
                matriculaRedirecionar($rota('pagamento'));
            }
        }
    }

    // Pagamento.

    if ($acao === 'pagamento') {

        $plano = $model->plano(
            (int) ($dados['plano_id'] ?? 0)
        );

        $filial = $model->filial(
            (int) ($dados['filial_id'] ?? 0)
        );

        if (
            !$plano ||
            !$filial ||
            (
                $existente &&
                (int) $filial['id'] !==
                    (int) $existente['filial_id']
            ) ||
            (
                $leadAtual &&
                (int) $filial['id'] !==
                    (int) $leadAtual['filial_id']
            )
        ) {

            $dados['erro_flash'] =
                'O plano ou a unidade não está disponível.';

            $salvar($dados);

            matriculaRedirecionar($rota('filial'));
        }

        try {

            $cobrancas = MatriculaModel::cobrancas($plano);

        } catch (MatriculaErro $e) {

            $dados['erro_flash'] = $e->getMessage();

            $salvar($dados);

            matriculaRedirecionar($rota('filial'));
        }

        $ofertaAtual = [
            'plano_id' => (int) $plano['id'],
            'filial_id' => (int) $filial['id'],
            'duracao' => $plano['duracao'],
            'total' => $cobrancas['total']
        ];

        if ($postValido) {

            $metodoEscolhido = MatriculaModel::texto(
                $_POST['metodo'] ?? ''
            );

            if (!isset($metodos[$metodoEscolhido])) {

                $erro = 'Selecione uma forma de pagamento autorizada.';

            } elseif (
                ($dados['oferta'] ?? null) !== $ofertaAtual
            ) {

                $erro =
                    'Confira as condições atualizadas antes de finalizar.';

            } else {

                $dados['metodo'] = $metodoEscolhido;

                try {

                    $resultado = $model->criarPendente(
                        $dados,
                        $ofertaAtual
                    );

                    $resultado['identidade'] = $identidade;

                    $_SESSION[$chaveResultado] = $resultado;

                    unset($_SESSION[$chave]);

                    matriculaRedirecionar($rota('sucesso'));

                } catch (MatriculaErro $e) {

                    $erro = $e->getMessage();

                } catch (Throwable $e) {

                    error_log(
                        '[GymFlow][Matricula] ' .
                        get_class($e) .
                        ' | código ' . $e->getCode() .
                        ' | linha ' . $e->getLine()
                    );

                    $erro =
                        'Não foi possível concluir a matrícula. Tente novamente.';
                }
            }
        }

        $dados['oferta'] = $ofertaAtual;

        $salvar($dados);
    }

    require __DIR__ .
        '/../views/matricula/' .
        $acao .
        '.php';

} catch (Throwable $e) {

    error_log(
        '[GymFlow][MatriculaController] ' .
        get_class($e) .
        ' | código ' . $e->getCode() .
        ' | linha ' . $e->getLine()
    );

    http_response_code(503);

    echo 'Não foi possível carregar a matrícula. Tente novamente mais tarde.';
}