<?php
if (!isset($tituloPagina)) {
    header("Location: " . BASE_URL . "/app/controllers/FluxoCaixaController.php");
    exit;
}

$tituloPagina = "Lançar custo";
$cssEspecifico = BASE_URL . '/assets/css/jorge-financeiro.css';

include __DIR__ . '/../shared/header.php';
include __DIR__ . '/../shared/sidebar.php';
?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/jorge-financeiro.css">

<main class="conteudo fluxo-page">

    <div class="fin-page-header">
        <div class="fin-header-info">
            <h1>Lançar Despesa / Custo</h1>
            <p>Registre saídas e custos operacionais da academia no fluxo de caixa.</p>
        </div>

        <div class="fin-header-actions">
            <a href="<?= BASE_URL ?>/app/controllers/FluxoCaixaController.php"
               class="fin-btn fin-btn-secondary fin-btn-sm">
                ← Voltar ao Fluxo
            </a>
        </div>
    </div>

    <section class="fin-form-card">

        <h2>Novo Lançamento</h2>

        <p class="subtitle">
            Preencha as informações detalhadas da despesa operacional.
        </p>

        <?php if (!empty($_GET['erro'])): ?>
            <div class="fin-alerta fin-alerta-erro" style="margin-bottom: 20px; padding: 12px 16px; border-radius: 8px; background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.3); color: #ef4444; font-size: 14px;">
                <?php
                $msgErro = match ($_GET['erro']) {
                    'campos' => 'Preencha todos os campos obrigatórios com valores válidos.',
                    'filial_invalida' => 'A filial selecionada é inválida ou não pertence à sua academia.',
                    'falha_salvar' => 'Não foi possível registrar a despesa. Tente novamente.',
                    default => 'Ocorreu um erro ao processar o lançamento.'
                };
                echo htmlspecialchars($msgErro, ENT_QUOTES, 'UTF-8');
                ?>
            </div>
        <?php endif; ?>

        <form
            id="form-lancar-custo"
            method="POST"
            action="<?= BASE_URL ?>/app/controllers/FluxoCaixaController.php?acao=confirmar_lancamento"
        >
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['fluxo_caixa_csrf'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <div class="fin-form-grid">

                <?php if (!empty($filiais) && count($filiais) > 1): ?>
                    <div class="fin-form-group col-span-2">
                        <label for="filial_id" class="fin-form-label">
                            Filial / Unidade <span class="required">*</span>
                        </label>
                        <select name="filial_id" id="filial_id" class="fin-form-select" required>
                            <?php foreach ($filiais as $f): ?>
                                <option value="<?= (int) $f['id'] ?>"><?= htmlspecialchars($f['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php elseif (!empty($filiais)): ?>
                    <input type="hidden" name="filial_id" value="<?= (int) $filiais[0]['id'] ?>">
                <?php endif; ?>

                <div class="fin-form-group col-span-2">
                    <label for="descricao" class="fin-form-label">
                        Descrição da Despesa
                        <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        name="descricao"
                        id="descricao"
                        class="fin-form-input"
                        placeholder="Ex: Manutenção de esteiras, Compra de anilhas, Aluguel"
                        maxlength="255"
                        required
                    >
                </div>

                <div class="fin-form-group">

                    <label for="categoria" class="fin-form-label">
                        Categoria
                        <span class="required">*</span>
                    </label>

                    <select
                        name="categoria"
                        id="categoria"
                        class="fin-form-select"
                        required
                    >
                        <option value="Infraestrutura">Infraestrutura</option>
                        <option value="Equipamentos">Equipamentos</option>
                        <option value="Contas de Consumo">Contas de Consumo (Água/Luz/Net)</option>
                        <option value="Pessoal">Pessoal / Folha</option>
                        <option value="Marketing">Marketing & Divulgação</option>
                        <option value="Outros">Outros</option>
                    </select>

                </div>

                <div class="fin-form-group">

                    <label for="valor" class="fin-form-label">
                        Valor (R$)
                        <span class="required">*</span>
                    </label>

                    <input
                        type="number"
                        name="valor"
                        id="valor"
                        class="fin-form-input"
                        step="0.01"
                        min="0.01"
                        max="99999999.99"
                        placeholder="0,00"
                        required
                    >

                </div>

                <div class="fin-form-group col-span-2">

                    <label for="data" class="fin-form-label">
                        Data do Pagamento / Lançamento
                        <span class="required">*</span>
                    </label>

                    <input
                        type="date"
                        name="data"
                        id="data"
                        class="fin-form-input"
                        value="<?= date('Y-m-d') ?>"
                        required
                    >

                </div>

            </div>

            <div class="fin-form-actions">

                <button type="submit" class="fin-btn fin-btn-primary">
                    Registrar Custo
                </button>

                <a href="<?= BASE_URL ?>/app/controllers/FluxoCaixaController.php"
                   class="fin-btn fin-btn-secondary">
                    Cancelar
                </a>

            </div>

        </form>

    </section>

</main>

<script>
document.getElementById('form-lancar-custo')
    .addEventListener('submit', function (event) {

        const descricao = document.getElementById('descricao').value.trim();
        const categoria = document.getElementById('categoria').value;
        const valor = Number(document.getElementById('valor').value);
        const data = document.getElementById('data').value;

        const valorFormatado = valor.toLocaleString('pt-BR', {
            style: 'currency',
            currency: 'BRL'
        });

        const dataFormatada = data.split('-').reverse().join('/');

        const mensagem =
            'Deseja realmente registrar este custo?\n\n' +
            'Descrição: ' + descricao + '\n' +
            'Categoria: ' + categoria + '\n' +
            'Valor: ' + valorFormatado + '\n' +
            'Data: ' + dataFormatada + '\n\n' +
            'ATENÇÃO: após o registro, o lançamento não poderá ser editado pelo sistema.';

        if (!window.confirm(mensagem)) {
            event.preventDefault();
        }

    });
</script>

<?php include __DIR__ . '/../shared/footer.php'; ?>
