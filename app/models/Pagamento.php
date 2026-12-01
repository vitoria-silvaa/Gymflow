<?php
// app/models/Pagamento.php

require_once __DIR__ . '/Database.php';

$operacao  = $operacao ?? '';
$erroModel = '';

/* 1. BUSCAR PAGAMENTO POR MATRÍCULA */
if ($operacao === 'buscar_por_matricula') {
    $matricula_id = (int) ($matricula_id ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM pagamentos WHERE matricula_id = :matricula_id ORDER BY id DESC LIMIT 1");
    $stmt->execute([':matricula_id' => $matricula_id]);
    $pagamento = $stmt->fetch() ?: null;
}

/* 2. ATUALIZAR STATUS DO PAGAMENTO (WEBHOOK / CONFIRMAÇÃO) */
elseif ($operacao === 'atualizar_status') {
    $mercado_pago_id = trim($mercado_pago_id ?? '');
    $novo_status     = trim($novo_status ?? 'pendente');

    try {
        $stmt = $pdo->prepare("SELECT * FROM pagamentos WHERE mercado_pago_id = :mp_id LIMIT 1");
        $stmt->execute([':mp_id' => $mercado_pago_id]);
        $pagamento = $stmt->fetch();

        if ($pagamento) {
            $pdo->beginTransaction();

            $stmtUpdate = $pdo->prepare("UPDATE pagamentos SET status = :status, confirmado_em = COALESCE(confirmado_em, NOW()) WHERE id = :id");
            $stmtUpdate->execute([
                ':status' => $novo_status,
                ':id'     => $pagamento['id']
            ]);

            // Se aprovado, ativa a matrícula, ativa o aluno e liquida a 1ª fatura em contas
            if ($novo_status === 'aprovado') {
                $stmtAtiva = $pdo->prepare("UPDATE matriculas SET ativa = 1, status_matricula = 'ativa' WHERE id = :matricula_id");
                $stmtAtiva->execute([':matricula_id' => $pagamento['matricula_id']]);

                $stmtAluno = $pdo->prepare("
                    UPDATE alunos a
                    INNER JOIN matriculas m ON m.aluno_id = a.id
                    SET a.status = 'Ativo'
                    WHERE m.id = :matricula_id AND a.status = 'Inativo'
                ");
                $stmtAluno->execute([':matricula_id' => $pagamento['matricula_id']]);

                $forma = ($pagamento['metodo'] === 'pix') ? 'PIX' : 'Cartão de Crédito';
                $stmtConta = $pdo->prepare("
                    UPDATE contas 
                    SET status = 'Pago', forma_pagamento = :forma, pago_em = NOW() 
                    WHERE matricula_id = :matricula_id AND status = 'Aberto' 
                    ORDER BY vencimento ASC LIMIT 1
                ");
                $stmtConta->execute([
                    ':forma'        => $forma,
                    ':matricula_id' => $pagamento['matricula_id']
                ]);

                // Atualiza o status do lead para 'Convertido' caso a matrícula tenha origem no CRM
                $stmtLead = $pdo->prepare("
                    UPDATE leads l
                    INNER JOIN matriculas m ON m.lead_id = l.id
                    SET l.status = 'Convertido'
                    WHERE m.id = :matricula_id AND l.status <> 'Convertido'
                ");
                $stmtLead->execute([':matricula_id' => $pagamento['matricula_id']]);
            }

            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $erroModel = $e->getMessage();
    }
}


/* 3. CONFIRMAR PAGAMENTO SIMULADO */
elseif (in_array($operacao, ['simular_cartao', 'simular_pix'], true)) {

    $identidade = $operacao === 'simular_pix'
        ? ($identidadePix ?? [])
        : $_SESSION;

    $empresa = (int) ($identidade['company_id'] ?? 0);
    $usuario = (int) ($identidade['usuario_id'] ?? 0);
    $aluno = (int) ($identidade['aluno_id'] ?? 0);

    if (!$demoCartao || $empresa <= 0 || $usuario <= 0 ||
        $aluno <= 0 || ($identidade['usuario_role'] ?? '') !== 'Aluno' ||
        ($operacao === 'simular_pix'
            ? $metodo !== 'pix'
            : !in_array($metodo, ['credito', 'debito'], true))) {
        throw new DomainException('Pagamento não autorizado.');
    }

    $pdo->beginTransaction();

    try {
        $consultar = static function ($sql, $params = []) use ($pdo) {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        };

        $consultar("SELECT id FROM companies WHERE id = ? FOR UPDATE",
            [$empresa]);

        $c = $consultar("
            SELECT c.*, m.ativa, m.status_matricula, m.fim,
                   m.lead_id, f.id AS unidade_id, a.status AS aluno_status,
                   CURRENT_DATE() AS hoje
            FROM contas c
            JOIN alunos a ON a.id = c.aluno_id
            JOIN matriculas m ON m.id = c.matricula_id AND m.aluno_id = a.id
            JOIN filiais fa ON fa.id = a.filial_id
            JOIN filiais f ON f.id = COALESCE(m.filial_id, a.filial_id)
                AND f.company_id = fa.company_id
            JOIN planos p ON p.id = m.plano_id AND p.company_id = f.company_id
            JOIN users u ON u.aluno_id = a.id AND u.company_id = f.company_id
            WHERE c.id = ? AND a.id = ? AND u.id = ?
              AND f.company_id = ? AND u.role = 'Aluno'
            FOR UPDATE
        ", [$conta_id, $aluno, $usuario, $empresa])->fetch(PDO::FETCH_ASSOC);

        if (!$c || !in_array($c['status'], ['Aberto','Vencido','Atrasado'], true)
            || $c['pago_em'] !== null || (float) $c['valor'] <= 0) {
            throw new DomainException('Fatura indisponível ou já paga.');
        }

        $matricula = (int) $c['matricula_id'];

        $primeira = (int) $consultar("
            SELECT id FROM contas WHERE matricula_id = ? AND aluno_id = ?
            ORDER BY vencimento, id LIMIT 1 FOR UPDATE
        ", [$matricula, $aluno])->fetchColumn() === $conta_id;

        $pg = $consultar("
            SELECT * FROM pagamentos WHERE conta_id = ? FOR UPDATE
        ", [$conta_id])->fetch(PDO::FETCH_ASSOC);

        if ($pg && ((int) $pg['matricula_id'] !== $matricula ||
            $pg['status'] !== 'pendente' ||
            !empty($pg['mercado_pago_id']) || !empty($pg['referencia']) ||
            $pg['confirmado_em'] !== null || $pg['recebido_por'] !== null)) {
            throw new DomainException('Já existe uma transação vinculada à fatura.');
        }

        if ($consultar("
            SELECT id FROM pagamentos
            WHERE matricula_id = ? AND conta_id IS NULL
              AND (status = 'pendente' OR (status = 'aprovado' AND ? = 1))
            LIMIT 1 FOR UPDATE
        ", [$matricula, $primeira ? 1 : 0])->fetchColumn()) {
            throw new DomainException('Existe um pagamento antigo sem vínculo. Solicite revisão.');
        }

        $status = strtolower(trim((string) $c['status_matricula']));
        $ativar = !(int) $c['ativa'];

        if ($ativar) {
            if (!$primeira || $status !== 'pendente' || $c['fim'] < $c['hoje'] ||
                !in_array($c['aluno_status'], ['Ativo','Inativo'], true)) {
                throw new DomainException('Regularize a matrícula inicial na recepção.');
            }

            if ($consultar("
                SELECT id FROM matriculas
                WHERE aluno_id = ? AND id <> ? AND ativa = 1
                LIMIT 1 FOR UPDATE
            ", [$aluno, $matricula])->fetchColumn()) {
                throw new DomainException('Já existe outra matrícula ativa.');
            }

        } elseif (!in_array($status, ['', 'ativa', 'ativo'], true)) {
            throw new DomainException('Matrícula indisponível.');
        }

        $referencia = ($metodo === 'pix' ? 'SIM-PIX-' : 'SIM-CARTAO-')
            . bin2hex(random_bytes(12));

        $forma = match ($metodo) {
            'pix' => 'Pix simulado',
            'credito' => 'Crédito simulado',
            'debito' => 'Débito simulado'
        };

        if ($pg) {
            $consultar("
                UPDATE pagamentos SET valor = ?, metodo = ?,
                    status = 'aprovado', referencia = ?, confirmado_em = NOW()
                WHERE id = ?
            ", [$c['valor'], $metodo, $referencia, $pg['id']]);

        } else {
            $consultar("
                INSERT INTO pagamentos
                    (matricula_id, conta_id, valor, metodo, status, referencia, confirmado_em)
                VALUES (?, ?, ?, ?, 'aprovado', ?, NOW())
            ", [$matricula, $conta_id, $c['valor'], $metodo, $referencia]);
        }

        $baixa = $consultar("
            UPDATE contas SET status = 'Pago', forma_pagamento = ?, pago_em = NOW()
            WHERE id = ? AND pago_em IS NULL
              AND status IN ('Aberto','Vencido','Atrasado')
        ", [$forma, $conta_id]);

        if ($baixa->rowCount() !== 1) {
            throw new DomainException('Não foi possível quitar a fatura.');
        }

        if ($ativar) {
            $consultar("
                UPDATE matriculas SET ativa = 1, status_matricula = 'ativa'
                WHERE id = ?
            ", [$matricula]);

            $consultar("
                UPDATE alunos SET status = 'Ativo'
                WHERE id = ? AND status = 'Inativo'
            ", [$aluno]);

            if (!empty($c['lead_id'])) {
                $leadAlterado = $consultar("
                    UPDATE leads SET status = 'Convertido'
                    WHERE id = ? AND filial_id = ?
                      AND status = 'Aguardando pagamento'
                ", [$c['lead_id'], $c['unidade_id']])->rowCount();

                if ($leadAlterado !== 1) {

                    throw new DomainException(
                        'O vínculo com o CRM precisa ser conferido.'
                    );
                }
            }
        }

        $pdo->commit();

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}