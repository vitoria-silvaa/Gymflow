<?php

function portfolioLerDestaque(int $empresa): int
{
    if ($empresa <= 0) {
        return 0;
    }

    $arquivo = dirname(__DIR__, 2)
        . '/storage/portfolio-destaques/'
        . $empresa . '.php';

    if (!is_file($arquivo)) {
        return 0;
    }

    $handle = @fopen($arquivo, 'rb');

    if (!$handle) {
        return 0;
    }

    $conteudo = '';

    try {
        if (flock($handle, LOCK_SH)) {
            $conteudo = stream_get_contents($handle);
            flock($handle, LOCK_UN);
        }
    } finally {
        fclose($handle);
    }

    $prefixo = "<?php exit; ?>\n";

    if (!str_starts_with($conteudo, $prefixo)) {
        return 0;
    }

    $valor = trim(substr($conteudo, strlen($prefixo)));

    return ctype_digit($valor) ? (int) $valor : 0;
}

function portfolioSalvarDestaque(
    int $empresa,
    int $plano
): void {

    if ($empresa <= 0 || $plano < 0) {
        throw new RuntimeException('Configuracao invalida.');
    }

    $pasta = dirname(__DIR__, 2)
        . '/storage/portfolio-destaques';

    if (
        !is_dir($pasta) &&
        !mkdir($pasta, 0775, true) &&
        !is_dir($pasta)
    ) {
        throw new RuntimeException('Pasta indisponivel.');
    }

    $arquivo = $pasta . '/' . $empresa . '.php';

    $conteudo = "<?php exit; ?>\n" . $plano;

    $gravado = file_put_contents(
        $arquivo,
        $conteudo,
        LOCK_EX
    );

    if ($gravado !== strlen($conteudo)) {
        throw new RuntimeException(
            'Nao foi possivel salvar o destaque.'
        );
    }
}
