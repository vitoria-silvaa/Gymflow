<?php

ini_set('display_errors', '0');

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');

$config = __DIR__ . '/../../config/pagamentos-demo.local.php';
$configPix = __DIR__ . '/../../config/pix-demo.local.php';

$demoCartao = is_file($config) && (require $config) === true;
$chave = is_file($configPix) ? require $configPix : '';

if (!$demoCartao || !is_string($chave) ||
    !preg_match('/^[a-f0-9]{64}$/D', $chave)) {
    http_response_code(403);
    exit('Simulador indisponível.');
}

$token = $_GET['token'] ?? '';

if (!is_string($token) ||
    !preg_match('/^([1-9][0-9]{0,9}\.){4}[0-9]{10}\.[a-f0-9]{64}$/D', $token)) {
    http_response_code(403);
    exit('Link inválido.');
}

$partes = explode('.', $token);
$dados = implode('.', array_slice($partes, 0, 5));

if (!hash_equals(
        hash_hmac('sha256', $dados, $chave),
        $partes[5]
    ) || (int) $partes[4] < time()) {

    http_response_code(403);
    exit('Link inválido ou expirado. Gere outro QR Code.');
}

$empresa = (int) $partes[0];
$usuario = (int) $partes[1];
$aluno = (int) $partes[2];
$conta_id = (int) $partes[3];

$csrf = hash_hmac('sha256', 'confirmar:' . $token, $chave);

$requisicao = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (!in_array($requisicao, ['GET', 'POST'], true)) {
    http_response_code(405);
    exit;
}

require_once __DIR__ . '/../models/Database.php';

try {

    // Confere a fatura, o aluno e a empresa.

    $stmt = $pdo->prepare("
        SELECT c.id, c.valor, c.status, c.pago_em,
               c.forma_pagamento
        FROM contas c
        JOIN alunos a ON a.id = c.aluno_id
        JOIN matriculas m ON m.id = c.matricula_id
            AND m.aluno_id = a.id
        JOIN filiais fa ON fa.id = a.filial_id
        JOIN filiais f ON f.id = COALESCE(m.filial_id, a.filial_id)
            AND f.company_id = fa.company_id
        JOIN planos p ON p.id = m.plano_id
            AND p.company_id = f.company_id
        JOIN users u ON u.aluno_id = a.id
            AND u.company_id = f.company_id
        WHERE c.id = ? AND a.id = ? AND u.id = ?
            AND f.company_id = ? AND u.role = 'Aluno'
        LIMIT 1
    ");

    $stmt->execute([$conta_id, $aluno, $usuario, $empresa]);

    $conta = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$conta) {
        http_response_code(403);
        exit('Fatura indisponível.');
    }

    $pago = $conta['status'] === 'Pago';

    $disponivel = !$pago &&
        $conta['pago_em'] === null &&
        (float) $conta['valor'] > 0 &&
        in_array($conta['status'],
            ['Aberto', 'Atrasado', 'Vencido'], true);

    // Resposta para a consulta automática do computador.

    if ($requisicao === 'GET' && isset($_GET['status'])) {

        header('Content-Type: application/json; charset=UTF-8');

        echo json_encode([
            'pago' => $pago,
            'disponivel' => $disponivel
        ]);

        exit;
    }

    $erro = '';

    // Somente POST confirma um pagamento.

    if ($requisicao === 'POST' && !$pago) {

        try {

            if (!$disponivel ||
                !is_string($_POST['csrf'] ?? null) ||
                !hash_equals($csrf, $_POST['csrf'])) {

                throw new DomainException('Pagamento não autorizado.');
            }

            $identidadePix = [
                'company_id' => $empresa,
                'usuario_id' => $usuario,
                'aluno_id' => $aluno,
                'usuario_role' => 'Aluno'
            ];

            $operacao = 'simular_pix';
            $metodo = 'pix';

            // Reutiliza a transação já existente do cartão.

            require __DIR__ . '/../models/Pagamento.php';

            $pago = true;

        } catch (DomainException $e) {
            $erro = $e->getMessage();

        } catch (Throwable $e) {
            error_log('[GymFlow][Pix] ' .
                get_class($e) . ' | ' . $e->getCode());

            $erro = 'Não foi possível confirmar o pagamento.';
        }
    }

} catch (Throwable $e) {
    http_response_code(500);
    exit('Pagamento temporariamente indisponível.');
}

$h = static fn($v) => htmlspecialchars(
    (string) $v,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GymFlow | Pix simulado</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 20px;
            background: #111827;
            color: #fff;
            font-family: Arial, sans-serif;
        }

        main {
            width: 100%;
            max-width: 420px;
            padding: 28px;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
        }

        h1 { margin: 0; font-size: 25px; }

        p { color: #cbd5e1; line-height: 1.6; }

        .valor {
            font-size: 36px;
            font-weight: bold;
            margin: 24px 0;
        }

        button {
            width: 100%;
            padding: 15px;
            background: #166534;
            color: white;
            border: 0;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
        }

        .sucesso { color: #86efac; }
        .erro { color: #fca5a5; }
        small { color: #cbd5e1; }
    </style>
</head>

<body>

<main>

    <h1>GymFlow</h1>
    <p>Pagamento Pix demonstrativo</p>

    <p>Fatura nº <?= (int) $conta['id'] ?></p>

    <div class="valor">
        R$ <?= number_format(
            (float) $conta['valor'], 2, ',', '.'
        ) ?>
    </div>

    <?php if ($pago): ?>

        <h2 class="sucesso">Fatura quitada!</h2>
        <p>Você já pode voltar ao computador.</p>

    <?php elseif ($disponivel): ?>

        <?php if ($erro): ?>
            <p class="erro"><?= $h($erro) ?></p>
        <?php endif; ?>

        <form method="POST" action="?token=<?= $h($token) ?>">

            <input type="hidden"
                   name="csrf"
                   value="<?= $h($csrf) ?>">

            <button type="submit">
                Simular pagamento
            </button>

        </form>

    <?php else: ?>

        <p class="erro">Fatura indisponível.</p>

    <?php endif; ?>

    <p><small>
        Nenhum dinheiro será transferido.
        Este pagamento é exclusivamente demonstrativo.
    </small></p>

</main>

</body>
</html>