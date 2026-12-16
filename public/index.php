<?php
require_once __DIR__ . '/_layout.php';
iniciarSessao();
require_once __DIR__ . '/../src/ProdutoRepository.php';
require_once __DIR__ . '/../src/MovimentacaoRepository.php';

Auth::requireLogin();

$produtos = new ProdutoRepository();
$movimentacoes = new MovimentacaoRepository();
$resumo = $produtos->summary();
$estoqueBaixo = $produtos->lowStock();
$ultimas = $movimentacoes->recent(8);

layoutHeader('Dashboard');
?>
<h1>Dashboard</h1>

<section class="cards">
    <div class="card stat">
        <span class="stat-value"><?= $resumo['total_produtos'] ?></span>
        <span class="stat-label">Produtos cadastrados</span>
    </div>
    <div class="card stat">
        <span class="stat-value"><?= $resumo['total_itens'] ?></span>
        <span class="stat-label">Itens em estoque</span>
    </div>
    <div class="card stat">
        <span class="stat-value"><?= moeda($resumo['valor_estoque']) ?></span>
        <span class="stat-label">Valor em estoque</span>
    </div>
    <div class="card stat <?= $resumo['estoque_baixo'] > 0 ? 'stat-warn' : '' ?>">
        <span class="stat-value"><?= $resumo['estoque_baixo'] ?></span>
        <span class="stat-label">Produtos em estoque baixo</span>
    </div>
</section>

<?php if ($estoqueBaixo): ?>
<section class="card">
    <h2>Precisa repor</h2>
    <table>
        <thead>
            <tr><th>Produto</th><th>SKU</th><th>Saldo</th><th>Mínimo</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($estoqueBaixo as $p): ?>
            <tr>
                <td><?= e($p['nome']) ?></td>
                <td><?= e($p['sku']) ?></td>
                <td><strong><?= (int) $p['quantidade'] ?></strong></td>
                <td><?= (int) $p['estoque_minimo'] ?></td>
                <td><a href="movimentar.php?produto_id=<?= (int) $p['id'] ?>&tipo=entrada">Registrar entrada</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php endif; ?>

<section class="card">
    <h2>Últimas movimentações</h2>
    <?php if (!$ultimas): ?>
        <p class="muted">Nenhuma movimentação registrada ainda.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr><th>Data</th><th>Produto</th><th>Tipo</th><th>Qtd.</th><th>Responsável</th></tr>
        </thead>
        <tbody>
        <?php foreach ($ultimas as $m): ?>
            <tr>
                <td><?= dataBr($m['criado_em']) ?></td>
                <td><?= e($m['produto_nome']) ?></td>
                <td><span class="badge badge-<?= e($m['tipo']) ?>"><?= $m['tipo'] === 'entrada' ? 'Entrada' : 'Saída' ?></span></td>
                <td><?= (int) $m['quantidade'] ?></td>
                <td><?= e($m['usuario_nome']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<?php layoutFooter(); ?>
