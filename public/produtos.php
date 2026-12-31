<?php
require_once __DIR__ . '/_layout.php';
iniciarSessao();
require_once __DIR__ . '/../src/ProdutoRepository.php';

Auth::requireLogin();

$repo = new ProdutoRepository();

// Exclusão (POST + CSRF, nunca por link GET)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrfCheck();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0) {
        $erro = $repo->delete($id);
        flash($erro ? 'error' : 'success', $erro ?? 'Produto excluído.');
    }
    redirect('produtos.php');
}

$search = trim(texto($_GET['q'] ?? ''));
$produtos = $repo->all($search);

layoutHeader('Produtos');
?>
<div class="page-head">
    <h1>Produtos</h1>
    <a class="btn btn-primary" href="produto_form.php">Novo produto</a>
</div>

<form class="search" method="get">
    <input type="search" name="q" placeholder="Buscar por nome ou SKU..."
           value="<?= e($search) ?>">
    <button class="btn" type="submit">Buscar</button>
    <?php if ($search !== ''): ?>
        <a class="btn" href="produtos.php">Limpar</a>
    <?php endif; ?>
</form>

<section class="card">
<?php if (!$produtos): ?>
    <p class="muted">Nenhum produto encontrado.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Produto</th><th>SKU</th><th>Categoria</th>
                <th>Preço</th><th>Saldo</th><th>Mínimo</th><th>Ações</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($produtos as $p): ?>
            <?php $baixo = (int) $p['quantidade'] <= (int) $p['estoque_minimo']; ?>
            <tr>
                <td><?= e($p['nome']) ?></td>
                <td><?= e($p['sku']) ?></td>
                <td><?= e($p['categoria']) ?></td>
                <td><?= moeda((float) $p['preco']) ?></td>
                <td>
                    <?= (int) $p['quantidade'] ?>
                    <?php if ($baixo): ?><span class="badge badge-alerta">repor</span><?php endif; ?>
                </td>
                <td><?= (int) $p['estoque_minimo'] ?></td>
                <td class="actions">
                    <a href="movimentar.php?produto_id=<?= (int) $p['id'] ?>">Movimentar</a>
                    <a href="produto_form.php?id=<?= (int) $p['id'] ?>">Editar</a>
                    <form method="post" onsubmit="return confirm('Excluir este produto e seu histórico?');">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button class="link-danger" type="submit">Excluir</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</section>
<?php layoutFooter(); ?>
