<?php
if (!isset($dados)) {
    $dados = [];
}

/** @var array $dados */
/** @var string $erro */

$tituloPagina = "Cadastrar Filial";
include __DIR__ . '/../shared/header.php';
include __DIR__ . '/../shared/sidebar.php';
?>

<div class="modal-overlay">

    <div class="modal-editar-filial">

        <div class="modal-editar-header">
            <h2>Nova Filial</h2>

            <a
                href="<?= BASE_URL ?>/app/controllers/FilialController.php?acao=listar"
                class="modal-fechar"
                aria-label="Fechar">
                ×
            </a>
        </div>

        <?php if (!empty($erro)): ?>
            <div class="mensagem-erro-filial">
                <?= htmlspecialchars($erro) ?>
            </div>
        <?php endif; ?>

        <form
            class="form-editar-filial"
            action="<?= BASE_URL ?>/app/controllers/FilialController.php?acao=cadastrar"
            method="POST">
            <input type="hidden" name="csrf_cadastro" value="<?= htmlspecialchars($csrfCadastro, ENT_QUOTES, 'UTF-8') ?>">

            <div class="campo-editar-filial">
                <label for="nome">Nome</label>

                <input
                    type="text"
                    id="nome"
                    name="nome"
                    value="<?= htmlspecialchars($dados['nome'] ?? '') ?>"
                    required>
            </div>

            <div class="campo-editar-filial">
                <label for="cnpj">CNPJ</label>

                <input
                    type="text"
                    id="cnpj"
                    name="cnpj"
                    value="<?= htmlspecialchars($dados['cnpj'] ?? '') ?>"
                    required>
            </div>

            <div class="campo-editar-filial">
                <label for="telefone">Telefone</label>

                <input
                    type="text"
                    id="telefone"
                    name="telefone"
                    value="<?= htmlspecialchars($dados['telefone'] ?? '') ?>">
            </div>
            
            <div class="campo-editar-filial">
                <label for="email">E-mail</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($dados['email'] ?? '') ?>">
            </div>
            
            <h3 class="ui-secao-titulo-topo">Endereço</h3>

            <?php require_once __DIR__ . '/../../helpers/endereco-cadastro.php'; gymflowEnderecoCampos($dados ?? [], true, 'campo-editar-filial', ''); ?>

            <div class="campo-editar-filial">
                <label for="responsavel">Responsável</label>

                <input
                    type="text"
                    id="responsavel"
                    name="responsavel"
                    value="<?= htmlspecialchars($dados['responsavel'] ?? '') ?>"
                    required>
            </div>

            <div class="modal-editar-acoes">

                <a
                    href="<?= BASE_URL ?>/app/controllers/FilialController.php?acao=listar"
                    class="btn-cancelar-editar">
                    Cancelar
                </a>

                <button
                    type="submit"
                    class="btn-salvar-editar">
                    Criar
                </button>

            </div>

        </form>

    </div>

    </div>

</div>



<?php include __DIR__ . '/../shared/footer.php'; ?>