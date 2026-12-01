<?php
// ============================================
// GYMFLOW - PORTAL DO ALUNO
// app/views/portal_aluno/faturas.php
// ============================================

if (!isset($todas_contas)) {
    http_response_code(403);
    exit('Acesso negado.');
}

$tituloPagina = 'Minhas Faturas';

$hoje = $hoje ?? date('Y-m-d');

$cssEspecifico = BASE_URL . '/assets/css/faturas.css';

$url = BASE_URL . '/app/controllers/PortalAlunoController.php?acao=faturas';

// ============================================
// FUNÇÕES AUXILIARES
// ============================================

$esc = function ($valor) {
    return htmlspecialchars(
        (string) ($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$data = function ($valor) {

    if (empty($valor)) {
        return 'Não informado';
    }

    $ts = strtotime($valor);

    return $ts === false
        ? 'Não informado'
        : date('d/m/Y', $ts);
};

// ============================================
// ORGANIZAÇÃO DAS ABAS
// ============================================

$abas = [

    'vencer' => [
        'titulo' => 'A vencer',
        'icone' => 'wallet',
        'classe' => 'aberto',
        'lista' => $a_vencer ?? []
    ],

    'atraso' => [
        'titulo' => 'Em atraso',
        'icone' => 'circle-alert',
        'classe' => 'atraso',
        'lista' => $em_atraso ?? []
    ],

    'pagas' => [
        'titulo' => 'Pagas',
        'icone' => 'circle-check',
        'classe' => 'pago',
        'lista' => $pagas ?? []
    ]
];

$aba = $aba ?? 'vencer';

if (!isset($abas[$aba])) {
    $aba = 'vencer';
}

$lista = $abas[$aba]['lista'];

$mensagens = [

    'vencer' =>
    'Você não possui faturas a vencer.',

    'atraso' =>
    'Você não possui faturas em atraso.',

    'pagas' =>
    'Você ainda não possui pagamentos registrados.'
];

require __DIR__ . '/../shared/header.php';

require __DIR__ . '/../shared/sidebar.php';

?>

<main class="faturas-page">

    <?php if (!empty($cartaoFlash)): ?>

        <div class="recibo-mensagem" role="status"
            data-tipo="<?= $cartaoFlash['ok'] ? 'sucesso' : 'erro' ?>">

            <?= $esc($cartaoFlash['texto']) ?>

        </div>

    <?php endif; ?>

    <!-- CABEÇALHO -->

    <header class="faturas-header">

        <h1>Minhas Faturas</h1>

        <p>
            Acompanhe suas mensalidades,
            pagamentos e recibos.
        </p>

    </header>

    <!-- RESUMO FINANCEIRO -->

    <section class="faturas-resumo">

        <?php foreach ($abas as $item): ?>

            <article class="resumo-card">

                <div class="resumo-icone resumo-icone-<?= $esc($item['classe']) ?>">

                    <i data-lucide="<?= $esc($item['icone']) ?>"></i>

                </div>

                <div>

                    <span>
                        <?= $esc($item['titulo']) ?>
                    </span>

                    <strong>
                        <?= count($item['lista']) ?>
                    </strong>

                </div>

            </article>

        <?php endforeach; ?>

    </section>

    <!-- LISTAGEM -->

    <section class="faturas-lista">

        <!-- ABAS -->

        <nav
            class="faturas-tabs"
            aria-label="Situação das faturas">

            <?php foreach ($abas as $chave => $item): ?>

                <a
                    href="<?= $esc($url . '&aba=' . $chave) ?>"
                    class="<?= $aba === $chave ? 'ativo' : '' ?>">

                    <span>
                        <?= $esc($item['titulo']) ?>
                    </span>

                    <strong>
                        <?= count($item['lista']) ?>
                    </strong>

                </a>

            <?php endforeach; ?>

        </nav>

        <!-- MENSAGEM DO DOWNLOAD -->

        <div
            id="reciboMensagem"
            class="recibo-mensagem"
            role="status"
            aria-live="polite"
            hidden>
        </div>

        <!-- ESTADO VAZIO -->

        <?php if (empty($lista)): ?>

            <div class="faturas-vazio">

                <div class="vazio-icone">

                    <i data-lucide="<?= $esc($abas[$aba]['icone']) ?>"></i>

                </div>

                <h2>Nenhuma fatura encontrada</h2>

                <p>
                    <?= $esc($mensagens[$aba]) ?>
                </p>

            </div>

        <?php else: ?>

            <div class="faturas-grid">

                <?php foreach ($lista as $conta): ?>

                    <?php

                    $paga = ($conta['status'] ?? '') === 'Pago';

                    $atrasada =
                        !$paga &&
                        ($conta['vencimento'] ?? '') < $hoje;

                    $classe = 'aberta';

                    $status = 'Aberto';

                    $classeStatus = 'aberto';

                    if ($paga) {

                        $classe = 'paga';

                        $status = 'Pago';

                        $classeStatus = 'pago';
                    } elseif ($atrasada) {

                        $classe = 'atrasada';

                        $status = 'Em atraso';

                        $classeStatus = 'atrasado';
                    }

                    $id = (int) ($conta['id'] ?? 0);

                    $urlRecibo = BASE_URL .
                        '/app/controllers/ReciboAlunoController.php?id=' .
                        $id;

                    ?>

                    <article class="fatura-card fatura-<?= $classe ?>">

                        <!-- CABEÇALHO -->

                        <div class="fatura-card-header">

                            <div>

                                <span class="fatura-label">
                                    MENSALIDADE
                                </span>

                                <h3 class="fatura-plano">

                                    <?= $esc(
                                        $conta['nome_plano']
                                            ?? 'Plano contratado'
                                    ) ?>

                                </h3>

                                <span class="fatura-data">

                                    Fatura nº <?= $id ?>

                                </span>

                            </div>

                            <span class="status status-<?= $classeStatus ?>">

                                <?= $status ?>

                            </span>

                        </div>

                        <!-- VALOR -->

                        <div class="fatura-valor">

                            <span>

                                <?= $paga
                                    ? 'Valor registrado como pago'
                                    : 'Valor da fatura' ?>

                            </span>

                            <strong>

                                R$ <?= number_format(
                                        (float) ($conta['valor'] ?? 0),
                                        2,
                                        ',',
                                        '.'
                                    ) ?>

                            </strong>

                        </div>

                        <!-- INFORMAÇÕES -->

                        <div class="fatura-info">

                            <div class="info-item">

                                <span>Vencimento</span>

                                <strong>

                                    <?= $data(
                                        $conta['vencimento'] ?? null
                                    ) ?>

                                </strong>

                            </div>

                            <div class="info-item">

                                <span>Unidade</span>

                                <strong>

                                    <?= $esc(
                                        $conta['nome_filial']
                                            ?? 'Não informado'
                                    ) ?>

                                </strong>

                            </div>

                            <?php if ($paga): ?>

                                <div class="info-item">

                                    <span>Pago em</span>

                                    <strong>

                                        <?= $data(
                                            $conta['pago_em'] ?? null
                                        ) ?>

                                    </strong>

                                </div>

                                <div class="info-item">

                                    <span>Forma de pagamento</span>

                                    <strong>

                                        <?= $esc(
                                            $conta['forma_pagamento']
                                                ?? 'Não informado'
                                        ) ?>

                                    </strong>

                                </div>

                            <?php else: ?>

                                <div class="info-item">

                                    <span>Situação</span>

                                    <strong class="<?= $atrasada
                                                        ? 'texto-atrasado'
                                                        : '' ?>">

                                        Pagamento pendente

                                    </strong>

                                </div>

                            <?php endif; ?>

                        </div>

                        <!-- AÇÕES -->

                        <div class="fatura-acoes">

                            <?php if ($paga && $id > 0): ?>

                                <button
                                    type="button"
                                    class="btn-recibo"
                                    data-recibo-url="<?= $esc($urlRecibo) ?>">

                                    <i data-lucide="download"></i>

                                    <span data-recibo-label>
                                        Baixar recibo em PDF
                                    </span>

                                </button>

                            <?php elseif (
                                $demoCartao && $id > 0 &&
                                in_array($conta['status'], ['Aberto','Vencido','Atrasado'], true)
                            ): ?>

                                <details class="cartao-demo">

                                    <summary class="btn-recibo">
                                        Pagar com cartão
                                    </summary>

                                    <form method="post"
                                          action="<?= $esc($url) ?>"
                                          autocomplete="off">

                                        <input type="hidden" name="csrf"
                                            value="<?= $esc($csrfCartao) ?>">

                                        <input type="hidden" name="conta_id"
                                            value="<?= $id ?>">

                                        <input type="hidden" name="aba"
                                            value="<?= $esc($aba) ?>">

                                        <p>
                                            Simulação. Utilize apenas o cartão
                                            de teste. Nenhum dinheiro será cobrado.
                                        </p>

                                        <label>
                                            Forma de pagamento

                                            <select name="metodo" required>
                                                <option value="credito">Cartão de crédito</option>
                                                <option value="debito">Cartão de débito</option>
                                            </select>
                                        </label>

                                        <label>
                                            Titular fictício

                                            <input name="titular"
                                                placeholder="ALUNO TESTE"
                                                required maxlength="40">
                                        </label>

                                        <label>
                                            Número fictício

                                            <input name="numero"
                                                placeholder="4242 4242 4242 4242"
                                                inputmode="numeric"
                                                pattern="(4242 ?4242 ?4242 ?4242|4000 ?0000 ?0000 ?0002)"
                                                maxlength="19" required>
                                        </label>

                                        <div class="cartao-demo-linha">

                                            <label>
                                                Validade

                                                <input name="validade"
                                                    placeholder="12/30"
                                                    maxlength="5" required>
                                            </label>

                                            <label>
                                                CVV de teste

                                                <input name="cvv"
                                                    type="password"
                                                    inputmode="numeric"
                                                    maxlength="3"
                                                    placeholder="123" required>
                                            </label>

                                        </div>

                                        <button type="submit" class="btn-recibo">
                                            Simular pagamento
                                        </button>

                                    </form>

                                </details>

                                <?php if ($pixDisponivel): ?>

                                    <?php $urlPix = $linkPix($id); ?>

                                    <details class="pix-demo"
                                        data-url="<?= $esc($urlPix) ?>">

                                        <summary class="btn-recibo">
                                            Pagar com Pix
                                        </summary>

                                        <div class="pix-conteudo">

                                            <strong>Pix simulado</strong>

                                            <p>Escaneie com a câmera do celular.</p>

                                            <div class="pix-qr"></div>

                                            <p class="pix-status" role="status">
                                                Aguardando pagamento...
                                            </p>

                                            <a href="<?= $esc($urlPix) ?>"
                                               target="_blank"
                                               rel="noopener noreferrer">

                                                Abrir página de pagamento

                                            </a>

                                            <small>
                                                Nenhum dinheiro será cobrado.
                                            </small>

                                        </div>

                                    </details>

                                <?php endif; ?>

                                <p class="aviso-pagamento">
                                    Dinheiro: pagamento presencial na recepção.
                                </p>

                            <?php elseif (!$paga): ?>

                                <span class="aviso-pagamento">

                                    <i data-lucide="info"></i>

                                    <?= $atrasada
                                        ? 'Entre em contato com a recepção.'
                                        : 'Pagamento disponível na recepção.' ?>

                                </span>

                            <?php endif; ?>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</main>

<!-- BIBLIOTECAS PDF -->

<script
    src="<?= BASE_URL ?>/vendor/jspdf/jspdf.umd.min.js"
    defer>
</script>

<script
    src="<?= BASE_URL ?>/vendor/jspdf/jspdf.plugin.autotable.min.js"
    defer>
</script>

<!-- GERADOR DE RECIBO -->

<script
    src="<?= BASE_URL ?>/assets/js/recibo-pdf.js"
    defer>
</script>

<script src="<?= BASE_URL ?>/vendor/qrcodejs/qrcode.min.js" defer></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('.pix-demo').forEach(function (painel) {

        let timer;
        let versao = 0;

        painel.addEventListener('toggle', function () {

            clearTimeout(timer);

            const atual = ++versao;

            if (!painel.open) return;

            const qr = painel.querySelector('.pix-qr');
            const status = painel.querySelector('.pix-status');

            const link = new URL(painel.dataset.url, location.href);

            if (!qr.children.length && typeof QRCode === 'function') {

                new QRCode(qr, {
                    text: link.href,
                    width: 240,
                    height: 240,
                    correctLevel: QRCode.CorrectLevel.M
                });

            } else if (typeof QRCode !== 'function') {

                qr.textContent = 'Utilize o link abaixo.';
            }

            const consulta = new URL(link.href);
            consulta.searchParams.set('status', '1');

            async function verificar() {

                if (!painel.open || atual !== versao) return;

                try {

                    const resposta = await fetch(consulta.href, {
                        cache: 'no-store',
                        credentials: 'same-origin'
                    });

                    if (!painel.open || atual !== versao) return;

                    if (resposta.status === 403) {
                        status.textContent =
                            'Link expirado. Atualize a página.';
                        return;
                    }

                    if (!resposta.ok) throw new Error('Falha na consulta');

                    const dados = await resposta.json();

                    if (!painel.open || atual !== versao) return;

                    if (dados.pago) {

                        painel.open = false;

                        const destino = new URL(location.href);
                        destino.searchParams.set('aba', 'pagas');

                        location.assign(destino.href);
                        return;
                    }

                    if (!dados.disponivel) {
                        status.textContent = 'Fatura indisponível.';
                        return;
                    }

                    status.textContent = 'Aguardando pagamento...';

                } catch (erro) {
                    status.textContent = 'Reconectando...';
                }

                if (painel.open && atual === versao) {
                    timer = setTimeout(verificar, 3000);
                }
            }

            verificar();
        });
    });
});
</script>

<?php require __DIR__ . '/../shared/footer.php'; ?>