<?php
// Endereco compartilhado: preserva o schema e os registros antigos.
function gymflowEnderecoReceber(array $post, bool $filial = false): array
{
    $r = ['endereco' => '', 'numero' => '', 'complemento' => '', 'erro' => null];
    $campos = ['endereco'=>1000, 'addr_cep'=>9, 'addr_rua'=>150,
        'addr_bairro'=>100, 'addr_cidade'=>100, 'addr_uf'=>2,
        'numero'=>20, 'complemento'=>100];
    $tamanho = static fn(string $x): int => function_exists('mb_strlen') ? mb_strlen($x, 'UTF-8') : strlen($x);
    $v = [];
    foreach ($campos as $k => $limite) {
        $x = $post[$k] ?? '';
        if (!is_string($x) || $tamanho($x) > $limite || ($k !== 'endereco' && preg_match('/[\r\n]/', $x))) {
            $r['erro'] = 'Confira os campos do endereço e seus limites.';
            return $r;
        }
        $v[$k] = trim($x);
    }
    $r['endereco'] = $v['endereco'];
    $r['numero'] = $v['numero'];
    $r['complemento'] = $v['complemento'];
    if (!isset($post['addr_form'])) return $r;
    $novo = $v['addr_cep'] !== '' || $v['addr_rua'] !== '' ||
        $v['addr_bairro'] !== '' || $v['addr_cidade'] !== '' || $v['addr_uf'] !== '' || (!$filial && ($v['numero'] !== '' || $v['complemento'] !== ''));
    // Registros anteriores podem ser mantidos sem reinterpretar o texto.
    if (!$novo && ($v['endereco'] !== '' || ($v['numero'] === '' && $v['complemento'] === ''))) return $r;
    if (!preg_match('/^\d{5}-?\d{3}$/D', $v['addr_cep'])) {
        $r['erro'] = 'Informe um CEP com 8 dígitos.'; return $r;
    }
    if ($v['addr_rua'] === '' || $v['numero'] === '' || $v['addr_bairro'] === '' || $v['addr_cidade'] === '') {
        $r['erro'] = 'Preencha rua, número (ou S/N), bairro e cidade.'; return $r;
    }
    $uf = strtoupper($v['addr_uf']);
    if (!in_array($uf, explode(' ', 'AC AL AP AM BA CE DF ES GO MA MT MS MG PA PB PR PE PI RJ RN RS RO RR SC SP SE TO'), true)) {
        $r['erro'] = 'Informe uma UF válida.'; return $r;
    }
    foreach (['addr_rua','addr_bairro','addr_cidade','numero','complemento'] as $k) {
        if (str_contains($v[$k], ' | ')) { $r['erro'] = 'Não use o separador | nos campos de endereço.'; return $r; }
    }
    $cep = str_replace('-', '', $v['addr_cep']);
    $cep = substr($cep, 0, 5) . '-' . substr($cep, 5);
    $r['endereco'] = $v['addr_rua'] . ($filial ? '' : ' | Número: ' . $v['numero']) .
        ' | Bairro: ' . $v['addr_bairro'] . ' | Cidade: ' . $v['addr_cidade'] . '/' . $uf . ' | CEP: ' . $cep;
    if (!$filial && $v['complemento'] !== '') $r['endereco'] .= ' | Complemento: ' . $v['complemento'];
    if ($tamanho($r['endereco']) > 500) $r['erro'] = 'O endereço deve ter até 500 caracteres.';
    return $r;
}

function gymflowEnderecoCampos(array $dados, bool $filial = false, string $grupo = 'fin-form-group', string $input = 'fin-form-input'): void
{
    $v = ['addr_cep'=>'','addr_rua'=>'','numero'=>'','addr_bairro'=>'','addr_cidade'=>'','addr_uf'=>'','complemento'=>''];
    $antigo = (string) ($dados['endereco'] ?? '');
    if ($filial) {
        $v['numero'] = (string) ($dados['numero'] ?? '');
        $v['complemento'] = (string) ($dados['complemento'] ?? '');
    }
    $inicio = $filial ? '(.+?)' : '(.+?) \| Número: (.*?)';
    if (preg_match('~^'.$inicio.' \| Bairro: (.*?) \| Cidade: (.*?)/([A-Z]{2}) \| CEP: (\d{5}-\d{3})(?: \| Complemento: (.*))?$~uD', $antigo, $m)) {
        $i = 1;
        $v['addr_rua'] = $m[$i++];
        if (!$filial) $v['numero'] = $m[$i++];
        $v['addr_bairro'] = $m[$i++]; $v['addr_cidade'] = $m[$i++];
        $v['addr_uf'] = $m[$i++]; $v['addr_cep'] = $m[$i++];
        if (!$filial) $v['complemento'] = $m[$i] ?? '';
        $antigo = '';
    }
    if (isset($_POST['addr_form'])) {
        foreach ($v as $k => $x) $v[$k] = is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
        $antigo = is_string($_POST['endereco'] ?? null) ? $_POST['endereco'] : '';
    }
    $h = static fn($x) => htmlspecialchars((string)$x, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $campos = [
        'addr_cep'=>['CEP',9,'00000-000','postal-code'],
        'addr_rua'=>['Rua / Logradouro',150,'Rua ou avenida','address-line1'],
        'numero'=>['Número',20,'123 ou S/N','off'],
        'addr_bairro'=>['Bairro',100,'Bairro','address-level3'],
        'addr_cidade'=>['Cidade',100,'Cidade','address-level2'],
        'addr_uf'=>['UF',2,'SP','address-level1'],
        'complemento'=>['Complemento (opcional)',100,'Apto, bloco, sala','address-line2']
    ];
    ?>
    <div data-gym-endereco data-filial="<?= $filial ? '1' : '0' ?>" class="gym-endereco" style="grid-column:1/-1;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px;margin:12px 0;width:100%">
        <input type="hidden" name="addr_form" value="1">
        <?php if ($antigo !== ''): ?>
            <div class="<?= $h($grupo) ?>" style="grid-column:1/-1">
                <label for="endereco">Endereço já cadastrado</label>
                <textarea id="endereco" name="endereco" class="<?= $h($input) ?>" maxlength="1000" rows="2"><?= $h($antigo) ?></textarea>
                <small>Para atualizar o endereço, preencha os campos abaixo. Caso contrário, o endereço anterior será mantido.</small>
            </div>
        <?php else: ?>
            <input type="hidden" name="endereco" value="">
        <?php endif; ?>
        <?php foreach ($campos as $nome => [$rotulo,$max,$placeholder,$auto]): ?>
            <div class="<?= $h($grupo) ?>" <?= $nome === 'complemento' ? 'style="grid-column:1/-1"' : '' ?>>
                <label for="<?= $h($nome) ?>"><?= $h($rotulo) ?></label>
                <input type="text" id="<?= $h($nome) ?>" name="<?= $h($nome) ?>" class="<?= $h($input) ?>" maxlength="<?= $max ?>" placeholder="<?= $h($placeholder) ?>" autocomplete="<?= $h($auto) ?>" value="<?= $h($v[$nome]) ?>" <?= $nome === 'addr_cep' ? 'inputmode="numeric" pattern="[0-9]{5}-?[0-9]{3}"' : '' ?>>
                <?php if ($nome === 'addr_cep'): ?>
                    <small data-cep-status role="status" aria-live="polite">Digite os 8 números do CEP.</small>
                    <button type="button" data-cep-buscar style="align-self:flex-start;cursor:pointer;font:inherit;color:inherit;background:transparent;border:1px solid currentColor;border-radius:6px;padding:5px 10px">Buscar CEP</button>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <script src="<?= $h(BASE_URL) ?>/assets/js/endereco-cadastro.js?v=1" defer></script>
    <?php
}
