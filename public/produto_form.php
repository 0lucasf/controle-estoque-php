<?php
require_once __DIR__ . '/_layout.php';
iniciarSessao();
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
    // Mostra no formato brasileiro para editar sem susto: 115,00
    'preco'          => $produto ? number_format((float) $produto['preco'], 2, ',', '.') : '',
    'quantidade'     => $produto['quantidade'] ?? 0,
    'estoque_minimo' => $produto['estoque_minimo'] ?? 5,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();

    $values['nome'] = trim(texto($_POST['nome'] ?? ''));
    $values['sku'] = trim(texto($_POST['sku'] ?? ''));
    $values['categoria'] = trim(texto($_POST['categoria'] ?? '')) ?: 'Geral';
    $values['preco'] = trim(texto($_POST['preco'] ?? ''));
    $preco = parseValorMonetario($values['preco']);
    $values['quantidade'] = trim(texto($_POST['quantidade'] ?? ''));
    $values['estoque_minimo'] = trim(texto($_POST['estoque_minimo'] ?? ''));
    $quantidade = inteiroNaFaixa($values['quantidade'], 0, 1000000);
    $estoqueMinimo = inteiroNaFaixa($values['estoque_minimo'], 0, 1000000);

    if ($values['nome'] === '') {
        $errors[] = 'Informe o nome do produto.';
    } elseif (mb_strlen($values['nome']) > 150) {
        $errors[] = 'O nome pode ter no máximo 150 caracteres.';
    }
    if ($values['sku'] === '') {
        $errors[] = 'Informe o SKU (código interno).';
    } elseif (mb_strlen($values['sku']) > 50) {
        $errors[] = 'O SKU pode ter no máximo 50 caracteres.';
    }
    if (mb_strlen($values['categoria']) > 80) {
        $errors[] = 'A categoria pode ter no máximo 80 caracteres.';
    }
    if ($preco === null || $preco > 99999999.99) {
        $errors[] = 'Informe um preço válido (ex.: 49,90).';
    }
    if ($estoqueMinimo === null) {
        $errors[] = 'O estoque mínimo deve ser um número inteiro, zero ou maior.';
    }
    if (!$id && $quantidade === null) {
        $errors[] = 'A quantidade inicial deve ser um número inteiro, zero ou maior.';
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
                    'preco'          => $preco,
                    'estoque_minimo' => $estoqueMinimo,
                ]);
                flash('success', 'Produto atualizado.');
            } else {
                $repo->create([
                    'nome'           => $values['nome'],
                    'sku'            => $values['sku'],
                    'categoria'      => $values['categoria'],
                    'preco'          => $preco,
                    'quantidade'     => $quantidade,
                    'estoque_minimo' => $estoqueMinimo,
                ], (int) Auth::user()['id']);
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
