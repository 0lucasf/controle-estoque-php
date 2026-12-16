<?php
session_start();
require_once __DIR__ . '/_layout.php';
require_once __DIR__ . '/../src/ProdutoRepository.php';
require_once __DIR__ . '/../src/MovimentacaoRepository.php';

Auth::requireLogin();

$produtos = new ProdutoRepository();
$resumo = $produtos->summary();
$estoqueBaixo = $produtos->lowStock();
$totais = (new MovimentacaoRepository())->last30DaysTotals();

layoutHeader('Relatório');
?>
<h1>Relatório</h1>

<section class="card">
    <h2>Resumo do estoque</h2>
    <table>
        <tbody>
            <tr><td>Produtos cadastrados</td><td><strong><?= $resumo['total_produtos'] ?></strong></td></tr>
            <tr><td>Itens em estoque</td><td><strong><?= $resumo['total_itens'] ?></strong></td></tr>
            <tr><td>Valor total em estoque</td><td><strong><?= moeda($resumo['valor_estoque']) ?></strong></td></tr>
            <tr><td>Produtos em estoque baixo</td><td><strong><?= $resumo['estoque_baixo'] ?></strong></td></tr>
        </tbody>
    </table>
</section>

<section class="card">
    <h2>Movimentações dos últimos 30 dias</h2>
    <table>
        <thead><tr><th>Tipo</th><th>Registros</th><th>Itens movimentados</th></tr></thead>
        <tbody>
            <tr>
                <td><span class="badge badge-entrada">Entradas</span></td>
                <td><?= $totais['entrada']['registros'] ?></td>
                <td><?= $totais['entrada']['itens'] ?></td>
            </tr>
            <tr>
                <td><span class="badge badge-saida">Saídas</span></td>
                <td><?= $totais['saida']['registros'] ?></td>
                <td><?= $totais['saida']['itens'] ?></td>
            </tr>
        </tbody>
    </table>
</section>

<section class="card">
    <h2>Produtos que precisam de reposição</h2>
    <?php if (!$estoqueBaixo): ?>
        <p class="muted">Nenhum produto abaixo do estoque mínimo. </p>
    <?php else: ?>
    <table>
        <thead><tr><th>Produto</th><th>SKU</th><th>Categoria</th><th>Saldo</th><th>Mínimo</th></tr></thead>
        <tbody>
        <?php foreach ($estoqueBaixo as $p): ?>
            <tr>
                <td><?= e($p['nome']) ?></td>
                <td><?= e($p['sku']) ?></td>
                <td><?= e($p['categoria']) ?></td>
                <td><strong><?= (int) $p['quantidade'] ?></strong></td>
                <td><?= (int) $p['estoque_minimo'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<?php layoutFooter(); ?>
