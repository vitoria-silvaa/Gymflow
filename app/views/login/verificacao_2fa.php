<?php
// GYMFLOW - VERIFICAÇÃO EM DUAS ETAPAS
// app/views/login/verificacao_2fa.php

if (!isset($erro)) {
    header(
        'Location: ' . BASE_URL .
        '/app/controllers/LoginController.php?acao=login'
    );
    exit;
}

$erro = $erro ?? '';
$sucesso = $sucesso ?? '';
$email = $email ?? '';

// Mensagem de reenvio via GET.
if (!empty($_GET['reenviado'])) {
    $sucesso = 'Um novo código foi enviado. Verifique suas notificações.';
}

// DEBUG: Exibe o código para testes (remover em produção).
$codigoDebug = $_SESSION['2fa_codigo'] ?? ($_GET['codigo'] ?? null);

$loginCorPrimaria = $loginCorPrimaria ?? '#ffb000';
$loginCorSecundaria = $loginCorSecundaria ?? '#0b0b0b';
$loginNomeAcademia = $loginNomeAcademia ?? '';

$validarCorLogin = static function ($cor, $padrao) {
    return is_string($cor)
        && preg_match('/^#[0-9a-fA-F]{6}$/', $cor)
        ? $cor
        : $padrao;
};

$loginCorPrimaria = $validarCorLogin(
    $loginCorPrimaria,
    '#ffb000'
);

$loginCorSecundaria = $validarCorLogin(
    $loginCorSecundaria,
    '#0b0b0b'
);

$contrasteLogin = static function ($hex) {
    $hex = ltrim($hex, '#');

    $r = hexdec(substr($hex, 0, 2)) / 255;
    $g = hexdec(substr($hex, 2, 2)) / 255;
    $b = hexdec(substr($hex, 4, 2)) / 255;

    $linearizar = static function ($canal) {
        return $canal <= 0.04045
            ? $canal / 12.92
            : (($canal + 0.055) / 1.055) ** 2.4;
    };

    $luminancia =
        0.2126 * $linearizar($r) +
        0.7152 * $linearizar($g) +
        0.0722 * $linearizar($b);

    $contrasteEscuro = ($luminancia + 0.05) / 0.05;
    $contrasteBranco = 1.05 / ($luminancia + 0.05);

    return $contrasteEscuro >= $contrasteBranco
        ? '#000000'
        : '#ffffff';
};

$loginTextoPrimaria = $contrasteLogin($loginCorPrimaria);

$escaparLogin = static function ($valor) {
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
};

$loginCssPath = __DIR__ . '/../../../assets/css/login.css';

$loginCssVersao = is_file($loginCssPath)
    ? filemtime($loginCssPath)
    : '1';

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Verificação em Duas Etapas | GymFlow</title>

    <link
        rel="stylesheet"
        href="<?= BASE_URL ?>/assets/css/global.css">

    <link
        rel="stylesheet"
        href="<?= BASE_URL ?>/assets/css/login.css?v=<?= $loginCssVersao ?>">

    <style>
        .login-page {
            --portfolio-primary: <?= $loginCorPrimaria ?>;
            --portfolio-secondary: <?= $loginCorSecundaria ?>;
            --portfolio-on-primary: <?= $loginTextoPrimaria ?>;
        }

        /* INPUT DE CÓDIGO 2FA */
        .two-factor-code-input {
            text-align: center;
            letter-spacing: 8px;
            font-size: 24px;
            font-weight: 700;
            padding-left: 15px !important;
        }

        .two-factor-info {
            margin-bottom: 20px;
            padding: 12px 14px;

            color: #a5d8ff;
            background-color: rgba(59, 130, 246, 0.08);

            border: 1px solid rgba(59, 130, 246, 0.30);
            border-radius: 7px;

            font-size: 13px;
            line-height: 1.5;
            text-align: center;
        }

        .two-factor-success {
            width: 100%;

            margin-bottom: 20px;
            padding: 12px 14px;

            color: #86efac;
            background-color: rgba(34, 197, 94, 0.08);

            border: 1px solid rgba(34, 197, 94, 0.30);
            border-radius: 7px;

            font-size: 13px;
            line-height: 1.5;
            text-align: center;
        }

        .two-factor-resend {
            display: flex;
            align-items: center;
            justify-content: center;

            gap: 5px;

            margin-top: 15px;

            font-size: 12px;
            color: #999999;
        }

        .two-factor-resend a {
            color: var(--login-primaria);

            font-weight: 600;
            text-decoration: none;

            transition: color var(--login-transicao);
        }

        .two-factor-resend a:hover {
            color: var(--login-texto);
        }
    </style>

</head>

<body>

    <main class="login-page">

        <div class="login-container">

            <!-- COLUNA ESQUERDA -->

            <section class="login-first-column">

                <div class="login-brand">
                    GYM<span>FLOW</span>
                </div>

                <div class="login-left-content">

                    <a
                        href="<?= BASE_URL ?>/app/controllers/LoginController.php?acao=login"
                        class="login-back-link">

                        Voltar ao login

                    </a>

                    <div class="login-title-line"></div>

                    <div class="login-introduction">

                        <?php if ($loginNomeAcademia !== ''): ?>

                            <h1 class="login-title">

                                Verificação em

                                <span>duas etapas</span>

                            </h1>

                            <p class="login-description">

                                Para garantir a segurança da sua conta na
                                <?= $escaparLogin($loginNomeAcademia) ?>,
                                precisamos confirmar sua identidade com um
                                código adicional.

                            </p>

                        <?php else: ?>

                            <h1 class="login-title">

                                Verificação em

                                <span>duas etapas</span>

                            </h1>

                            <p class="login-description">

                                Para garantir a segurança da sua conta,
                                precisamos confirmar sua identidade com um
                                código adicional enviado para você.

                            </p>

                        <?php endif; ?>

                    </div>

                    <div class="login-features">

                        <div class="login-feature">

                            <div>
                                <strong>Segurança</strong>
                                <span>Proteção extra para sua conta</span>
                            </div>

                        </div>

                        <div class="login-feature">

                            <div>
                                <strong>Confiança</strong>
                                <span>Apenas você acessa seus dados</span>
                            </div>

                        </div>

                        <div class="login-feature">

                            <div>
                                <strong>Rapidez</strong>
                                <span>Código recebido instantaneamente</span>
                            </div>

                        </div>

                    </div>

                </div>

            </section>

            <!-- COLUNA DIREITA -->

            <section class="login-second-column">

                <div
                    class="login-background-glow"
                    aria-hidden="true"></div>

                <div class="login-form-container">

                    <div
                        class="login-card-glow"
                        aria-hidden="true"></div>

                    <div class="form-brand">
                        GYM<span>FLOW</span>
                    </div>

                    <header class="login-header">

                        <h2 class="login-form-title">
                            Código de verificação
                        </h2>

                        <p class="login-form-description">
                            Informe o código de 6 dígitos enviado para
                            completar o acesso à sua conta.
                        </p>

                    </header>

                    <?php if (!empty($sucesso)): ?>

                        <div
                            class="two-factor-success"
                            role="status">

                            <?= $escaparLogin($sucesso) ?>

                        </div>

                    <?php endif; ?>

                    <?php if (!empty($erro)): ?>

                        <div
                            class="login-alert login-alert-error"
                            role="alert">

                            <?= $escaparLogin($erro) ?>

                        </div>

                    <?php endif; ?>

                    <div class="two-factor-info">
                        Um código foi enviado para o seu dispositivo.
                        Verifique suas notificações ou mensagens.
                    </div>

                    <!-- FORMULÁRIO -->

                    <form
                        action=""
                        method="POST"
                        class="login-form">

                        <!-- CÓDIGO -->

                        <div class="form-group">

                            <label
                                for="codigo"
                                class="form-label">

                                Código de verificação

                            </label>

                            <div class="input-wrapper">

                                <input
                                    type="text"
                                    class="form-input two-factor-code-input"
                                    id="codigo"
                                    name="codigo"
                                    placeholder="000000"
                                    maxlength="6"
                                    pattern="[0-9]{6}"
                                    inputmode="numeric"
                                    autocomplete="one-time-code"
                                    required>

                            </div>

                        </div>

                        <!-- VERIFICAR -->

                        <button
                            type="submit"
                            class="login-submit-button">

                            <span>Verificar código</span>

                        </button>

                    </form>

                    <div class="two-factor-resend">

                        <span>Não recebeu o código?</span>

                        <a
                            href="<?= BASE_URL ?>/app/controllers/LoginController.php?acao=reenviar_2fa">

                            Reenviar código

                        </a>

                    </div>

                    <div class="login-footer">

                        <span>
                            Problemas com a verificação?
                        </span>

                        <a href="<?= BASE_URL ?>/index.php#contato">
                            Entre em contato
                        </a>

                    </div>

                </div>

            </section>

        </div>

    </main>

    <script>
        // Formatação automática do campo de código
        document.addEventListener('DOMContentLoaded', function() {
            const codeInput = document.getElementById('codigo');

            if (codeInput) {
                codeInput.addEventListener('input', function(e) {
                    // Remove caracteres não numéricos
                    this.value = this.value.replace(/[^0-9]/g, '');

                    // Limita a 6 dígitos
                    if (this.value.length > 6) {
                        this.value = this.value.slice(0, 6);
                    }
                });

                // Focar automaticamente no campo
                codeInput.focus();
            }
        });
    </script>

</body>

</html>