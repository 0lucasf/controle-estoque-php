<?php
session_start();
require_once __DIR__ . '/_layout.php';
require_once __DIR__ . '/../src/ProdutoRepository.php';

Auth::requireLogin();

$repo = new ProdutoRepository();
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$produto = $id ? $repo->find($id) : null;

if ($id && !$produto) {
    flash('error', 'Produto não encontrado.');
    redirect('produtos.php');
}

$errors = [];
$values = [
    'nome'           => $produto['nome'] ?? '',
    'sku'            => $produto['sku'] ?? '',
    'categoria'      => $produto['categoria'] ?? 'Geral',
    'preco'          => $produto['preco'] ?? '',
    'quantidade'     => $produto['quantidade'] ?? 0,
    'estoque_minimo' => $produto['estoque_minimo'] ?? 5,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();

    $values['nome'] = trim($_POST['nome'] ?? '');
    $values['sku'] = trim($_POST['sku'] ?? '');
    $values['categoria'] = trim($_POST['categoria'] ?? '') ?: 'Geral';
    // Aceita preço no formato brasileiro: 1.234,56
    $precoRaw = str_replace(['.', ','], ['', '.'], trim($_POST['preco'] ?? ''));
    $values['preco'] = $precoRaw;
    $values['quantidade'] = $_POST['quantidade'] ?? 0;
    $values['estoque_minimo'] = $_POST['estoque_minimo'] ?? 0;

    if ($values['nome'] === '') {
        $errors[] = 'Informe o nome do produto.';
    }
    if ($values['sku'] === '') {
        $errors[] = 'Informe o SKU (código interno).';
    }
    if (!is_numeric($precoRaw) || (float) $precoRaw < 0) {
        $errors[] = 'Informe um preço válido.';
    }
    if (!is_numeric($values['estoque_minimo']) || (int) $values['estoque_minimo'] < 0) {
        $errors[] = 'O estoque mínimo deve ser zero ou maior.';
    }
    if (!$id && (!is_numeric($values['quantidade']) || (int) $values['quantidade'] < 0)) {
        $errors[] = 'A quantidade inicial deve ser zero ou maior.';
    }

    if (!$errors) {
        try {
            if ($id) {
                // Na edição o saldo não muda aqui: ele só muda por
                // movimentação, para o histórico ficar consistente.
                $repo->update($id, [
                    'nome'           => $values['nome'],
                    'sku'            => $values['sku'],
                    'categoria'      => $values['categoria'],
                    'preco'          => (float) $precoRaw,
                    'estoque_minimo' => (int) $values['estoque_minimo'],
                ]);
                flash('success', 'Produto atualizado.');
            } else {
                $repo->create([
                    'nome'           => $values['nome'],
                    'sku'            => $values['sku'],
                    'categoria'      => $values['categoria'],
                    'preco'          => (float) $precoRaw,
                    'quantidade'     => (int) $values['quantidade'],
                    'estoque_minimo' => (int) $values['estoque_minimo'],
                ]);
                flash('success', 'Produto cadastrado.');
            }
            redirect('produtos.php');
        } catch (PDOException $ex) {
            // 23000 = violação de unicidade (SKU repetido)
            $errors[] = $ex->getCode() === '23000'
                ? 'Já existe um produto com esse SKU.'
                : 'Erro ao salvar. Tente novamente.';
        }
    }
}

layoutHeader($id ? 'Editar produto' : 'Novo produto');
?>
<h1><?= $id ? 'Editar produto' : 'Novo produto' ?></h1>

<section class="card form-card">
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <?= csrfField() ?>
        <label>
            Nome *
            <input type="text" name="nome" required maxlength="150"
                   value="<?= e((string) $values['nome']) ?>">
        </label>
        <div class="grid-2">
            <label>
                SKU (código interno) *
                <input type="text" name="sku" required maxlength="50"
                       value="<?= e((string) $values['sku']) ?>">
            </label>
            <label>
                Categoria
                <input type="text" name="categoria" maxlength="80"
                       value="<?= e((string) $values['categoria']) ?>">
            </label>
        </div>
        <div class="grid-2">
            <label>
                Preço de venda (R$) *
                <input type="text" name="preco" required inputmode="decimal"
                       placeholder="Ex.: 49,90"
                       value="<?= e((string) $values['preco']) ?>">
            </label>
            <label>
                Estoque mínimo (alerta)
                <input type="number" name="estoque_minimo" min="0" step="1"
                       value="<?= e((string) $values['estoque_minimo']) ?>">
            </label>
        </div>
        <?php if (!$id): ?>
        <label>
            Quantidade inicial em estoque
            <input type="number" name="quantidade" min="0" step="1"
                   value="<?= e((string) $values['quantidade']) ?>">
        </label>
        <?php else: ?>
        <p class="muted">Saldo atual: <strong><?= (int) $produto['quantidade'] ?></strong>.
           Para ajustar o saldo, use <a href="movimentar.php?produto_id=<?= $id ?>">Movimentar</a>.</p>
        <?php endif; ?>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Salvar</button>
            <a class="btn" href="produtos.php">Cancelar</a>
        </div>
    </form>
</section>
<?php layoutFooter(); ?>
