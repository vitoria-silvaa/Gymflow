<?php
if (empty($pixUrl) || !isset($h)) {
    return;
}
?>

<div id="matricula-pix"
    data-url="<?= $h($pixUrl) ?>"
    style="
        text-align:center;
        border:1px solid var(--ui-borda,#b0b0b0);
        border-radius:10px;
        padding:20px;
        margin:16px 0;
    ">

    <strong>Pix simulado</strong>

    <p>
        Escaneie o QR Code para confirmar a primeira cobrança.
    </p>

    <h2>
        <?= $h(MatriculaModel::moeda(
            $resultado['primeira_parcela']
        )) ?>
    </h2>

    <div id="matricula-qr"
        style="
            background:white;
            width:fit-content;
            max-width:100%;
            padding:16px;
            margin:16px auto;
            border-radius:6px;
        ">
    </div>

    <p id="matricula-pix-status" role="status">
        Aguardando pagamento...
    </p>

    <a class="<?= $h($classes['secundario']) ?>"
       href="<?= $h($pixUrl) ?>"
       target="_blank"
       rel="noopener noreferrer">

        Abrir página de pagamento

    </a>

    <p>
        <small>
            Simulação. Nenhum dinheiro será transferido.
        </small>
    </p>

</div>

<script src="<?= BASE_URL ?>/vendor/qrcodejs/qrcode.min.js"></script>

<script>
(function () {

    const painel = document.getElementById('matricula-pix');
    const qr = document.getElementById('matricula-qr');
    const status = document.getElementById('matricula-pix-status');

    const link = new URL(
        painel.dataset.url,
        location.href
    );

    if (typeof QRCode === 'function') {

        new QRCode(qr, {
            text: link.href,
            width: 220,
            height: 220,
            correctLevel: QRCode.CorrectLevel.M
        });

    } else {

        qr.textContent = 'Use o link abaixo.';
    }

    link.searchParams.set('status', '1');

    async function consultar() {

        try {

            const r = await fetch(link.href, {
                cache: 'no-store'
            });

            if (r.status === 403) {

                status.textContent =
                    'QR expirado. Atualize a página.';

                return;
            }

            if (!r.ok) throw new Error();

            const dados = await r.json();

            if (dados.pago) {

                status.textContent = 'Pagamento confirmado!';

                location.reload();

                return;
            }

            if (!dados.disponivel) {

                status.textContent = 'Cobrança indisponível.';
                return;
            }

            status.textContent = 'Aguardando pagamento...';

        } catch (_) {

            status.textContent = 'Reconectando ao servidor...';
        }

        setTimeout(consultar, 3000);
    }

    consultar();

})();
</script>