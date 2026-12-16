<?php
session_start();
require_once __DIR__ . '/_layout.php';
require_once __DIR__ . '/../src/MovimentacaoRepository.php';

Auth::requireLogin();

$movimentacoes = (new MovimentacaoRepository())->recent(100);

layoutHeader('Movimentações');
?>
<div class="page-head">
    <h1>Movimentações</h1>
    <a class="btn btn-primary" href="movimentar.php">Nova movimentação</a>
</div>

<section class="card">
<?php if (!$movimentacoes): ?>
    <p class="muted">Nenhuma movimentação registrada ainda.</p>
<?php else: ?>
    <table>
        <thead>
            <tr><th>Data</th><th>Produto</th><th>Tipo</th><th>Qtd.</th><th>Observação</th><th>Responsável</th></tr>
        </thead>
        <tbody>
        <?php foreach ($movimentacoes as $m): ?>
            <tr>
                <td><?= dataBr($m['criado_em']) ?></td>
                <td><?= e($m['produto_nome']) ?></td>
                <td><span class="badge badge-<?= e($m['tipo']) ?>"><?= $m['tipo'] === 'entrada' ? 'Entrada' : 'Saída' ?></span></td>
                <td><?= (int) $m['quantidade'] ?></td>
                <td><?= e($m['observacao'] ?? '-') ?></td>
                <td><?= e($m['usuario_nome']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</section>
<?php layoutFooter(); ?>
