<?php
require_once __DIR__ . '/_layout.php';
iniciarSessao();
require_once __DIR__ . '/../src/ProdutoRepository.php';
require_once __DIR__ . '/../src/MovimentacaoRepository.php';

Auth::requireLogin();

$produtos = (new ProdutoRepository())->all();
$selectedId = isset($_GET['produto_id']) ? (int) $_GET['produto_id'] : 0;
$selectedTipo = ($_GET['tipo'] ?? 'entrada') === 'saida' ? 'saida' : 'entrada';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $produtoId = (int) texto($_POST['produto_id'] ?? '');
    $tipo = texto($_POST['tipo'] ?? '');
    $quantidade = inteiroNaFaixa(texto($_POST['quantidade'] ?? ''), 1, 1000000);
    $observacao = trim(texto($_POST['observacao'] ?? '')) ?: null;
    $selectedId = $produtoId;
    $selectedTipo = $tipo === 'saida' ? 'saida' : 'entrada';

    if ($quantidade === null) {
        $errors[] = 'A quantidade deve ser um número inteiro maior que zero.';
    }
    if ($observacao !== null && mb_strlen($observacao) > 255) {
        $errors[] = 'A observação pode ter no máximo 255 caracteres.';
    }

    try {
        if ($errors) {
            throw new InvalidArgumentException($errors[0]);
        }
        (new MovimentacaoRepository())->register(
            $produtoId,
            (int) Auth::user()['id'],
            $tipo,
            $quantidade,
            $observacao
        );
        flash('success', $tipo === 'entrada'
            ? 'Entrada registrada.'
            : 'Saída registrada.');
        redirect('movimentacoes.php');
    } catch (InvalidArgumentException $ex) {
        $errors[] = $ex->getMessage();
    }
}

layoutHeader('Movimentar estoque');
?>
<h1>Movimentar estoque</h1>

<section class="card form-card">
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <?php if (!$produtos): ?>
        <p class="muted">Cadastre um produto antes de movimentar o estoque.</p>
        <a class="btn btn-primary" href="produto_form.php">Novo produto</a>
    <?php else: ?>
    <form method="post">
        <?= csrfField() ?>
        <label>
            Produto *
            <select name="produto_id" required>
                <option value="">Selecione...</option>
                <?php foreach ($produtos as $p): ?>
                    <option value="<?= (int) $p['id'] ?>"
                        <?= $selectedId === (int) $p['id'] ? 'selected' : '' ?>>
                        <?= e($p['nome']) ?> (<?= e($p['sku']) ?>) — saldo: <?= (int) $p['quantidade'] ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="grid-2">
            <label>
                Tipo *
                <select name="tipo" required>
                    <option value="entrada" <?= $selectedTipo === 'entrada' ? 'selected' : '' ?>>Entrada (compra/reposição)</option>
                    <option value="saida" <?= $selectedTipo === 'saida' ? 'selected' : '' ?>>Saída (venda/consumo)</option>
                </select>
            </label>
            <label>
                Quantidade *
                <input type="number" name="quantidade" min="1" step="1" required>
            </label>
        </div>
        <label>
            Observação
            <input type="text" name="observacao" maxlength="255"
                   placeholder="Ex.: nota fiscal 1234, venda balcão...">
        </label>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Registrar</button>
            <a class="btn" href="produtos.php">Cancelar</a>
        </div>
    </form>
    <?php endif; ?>
</section>
<?php layoutFooter(); ?>
