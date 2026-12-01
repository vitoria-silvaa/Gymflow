<?php
// app/views/matricula/verificacao.php

if (!isset($model, $rota, $interno, $dados)) {
    http_response_code(403);
    exit;
}

$h = static fn($v) => htmlspecialchars(
    (string) $v,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

$erro = $erro ?? '';
$sucesso = $sucesso ?? '';
$emailDestino = $dados['email'] ?? '';

$tituloPagina = 'Verificação de e-mail';

$cssEspecifico = BASE_URL . '/assets/css/' .
    ($interno ? 'jorge-financeiro.css' : 'matricula.css');

if ($interno) {
    include __DIR__ . '/../shared/header.php';
    include __DIR__ . '/../shared/sidebar.php';
} else {
    include __DIR__ . '/../shared/portfolio_header.php';
}

?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/matricula-unificada.css">

<main class="<?= $interno
    ? 'conteudo financeiro-page matricula-interna matricula-unificada'
    : 'matricula-wrapper matricula-unificada' ?>">

    <div class="matricula-container">

        <header class="<?= $interno
            ? 'fin-page-header'
            : 'matricula-header-secao' ?>">

            <div class="<?= $interno ? 'fin-header-info' : '' ?>">

                <?php if ($interno): ?>
                    <h1>Verificação de e-mail</h1>
                <?php else: ?>
                    <h2>Verificação de e-mail</h2>
                <?php endif; ?>

                <p>Confirme seu endereço de e-mail para continuar a matrícula.</p>

            </div>

        </header>

        <?php if ($erro): ?>
            <div
                class="<?= $interno
                    ? 'fin-alert fin-alert-danger'
                    : 'matricula-alerta-erro' ?>"
                role="alert">
                <?= $h($erro) ?>
            </div>
        <?php endif; ?>

        <?php if ($sucesso): ?>
            <div
                class="<?= $interno
                    ? 'fin-alert fin-alert-success'
                    : 'matricula-alerta-sucesso' ?>"
                role="status">
                <?= $h($sucesso) ?>
            </div>
        <?php endif; ?>

        <section class="<?= $interno
            ? 'fin-form-card'
            : 'matricula-card' ?>">

            <p class="matricula-nota">
                Confirme o e-mail
                <strong><?= $h($emailDestino) ?></strong>.
                Envie o código e informe os seis dígitos recebidos.
            </p>

            <form id="form-verificacao"
                method="POST"
                action="<?= $h($rota('email_verificar')) ?>"
                data-enviar="<?= $h($rota('email_enviar_codigo')) ?>"
                data-continuar="<?= $h($rota('filial')) ?>">

                <input type="hidden"
                    name="csrf"
                    value="<?= $h($csrf) ?>">

                <div class="<?= $interno ? 'fin-form-group' : 'form-group' ?>">

                    <button type="button"
                        id="enviar-codigo"
                        class="<?= $interno
                            ? 'fin-btn fin-btn-secondary'
                            : 'btn-matricula-secundario' ?>">

                        Enviar código

                    </button>

                </div>

                <div class="<?= $interno ? 'fin-form-group' : 'form-group' ?>">

                    <label for="codigo">
                        Código de verificação
                    </label>

                    <input id="codigo"
                        name="codigo"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="6"
                        pattern="[0-9]{6}"
                        required
                        class="<?= $interno
                            ? 'fin-form-input'
                            : 'form-control' ?>">

                </div>

                <p id="status-verificacao"
                   role="status"
                   aria-live="polite"></p>

                <div class="<?= $interno
                    ? 'fin-form-actions'
                    : 'matricula-acoes' ?>">

                    <a href="<?= $h($rota('identificacao')) ?>"
                       class="<?= $interno
                           ? 'fin-btn fin-btn-secondary'
                           : 'btn-matricula-secundario' ?>">

                        Voltar

                    </a>

                    <button type="submit"
                        id="verificar-codigo"
                        class="<?= $interno
                            ? 'fin-btn fin-btn-primary'
                            : 'btn-matricula-principal' ?>">

                        Verificar e continuar

                    </button>

                </div>

            </form>

        </section>

    </div>

</main>

<script>
(function () {

    const form = document.getElementById('form-verificacao');
    const enviar = document.getElementById('enviar-codigo');
    const verificar = document.getElementById('verificar-codigo');
    const codigo = document.getElementById('codigo');
    const status = document.getElementById('status-verificacao');

    let timer;

    codigo.addEventListener('input', () => {
        codigo.value = codigo.value
            .replace(/[^0-9]/g, '')
            .slice(0, 6);
    });

    async function chamar(url) {

        const resposta = await fetch(url, {
            method: 'POST',
            body: new FormData(form),
            cache: 'no-store'
        });

        return resposta.json();
    }

    function cooldown(segundos) {

        clearInterval(timer);

        let n = Math.max(1, Number(segundos) || 60);

        enviar.disabled = true;
        enviar.textContent = 'Reenviar em ' + n + 's';

        timer = setInterval(() => {

            if (--n <= 0) {

                clearInterval(timer);

                enviar.disabled = false;
                enviar.textContent = 'Reenviar código';

            } else {

                enviar.textContent = 'Reenviar em ' + n + 's';
            }

        }, 1000);
    }

    enviar.addEventListener('click', async () => {

        enviar.disabled = true;
        status.textContent = 'Enviando código...';

        try {

            const r = await chamar(form.dataset.enviar);

            status.textContent = r.ok
                ? 'Código enviado. Confira seu e-mail.'
                : (r.erro || 'Não foi possível enviar.');

            if (r.ok || r.cooldown) {
                cooldown(r.cooldown || 60);
            } else {
                enviar.disabled = false;
            }

            if (r.ok) codigo.focus();

        } catch (_) {

            status.textContent =
                'Falha na conexão. Tente novamente.';

            enviar.disabled = false;
        }
    });

    form.addEventListener('submit', async e => {

        e.preventDefault();

        verificar.disabled = true;

        try {

            const r = await chamar(form.action);

            if (r.ok) {

                location.assign(form.dataset.continuar);
                return;
            }

            status.textContent = r.erro || 'Código inválido.';

        } catch (_) {

            status.textContent =
                'Falha na conexão. Tente novamente.';
        }

        verificar.disabled = false;
    });

})();
</script>

<?php

if ($interno) {
    include __DIR__ . '/../shared/footer.php';
} else {
    include __DIR__ . '/../shared/portfolio_footer.php';
}
?>