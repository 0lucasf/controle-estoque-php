<?php
// Cabeçalho e rodapé compartilhados pelas páginas internas.
// Uso: $pageTitle = 'Produtos'; require '_layout.php'; ... layoutFooter();
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/Auth.php';

function layoutHeader(string $title): void
{
    $user = Auth::user();
    $flash = getFlash();
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> · Controle de Estoque</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php">Controle de Estoque</a>
    <nav>
        <a href="index.php">Dashboard</a>
        <a href="produtos.php">Produtos</a>
        <a href="movimentacoes.php">Movimentações</a>
        <a href="relatorio.php">Relatório</a>
    </nav>
    <div class="user-box">
        <span><?= e($user['nome'] ?? '') ?></span>
        <form method="post" action="logout.php" class="logout-form">
            <?= csrfField() ?>
            <button type="submit" class="link-sair">Sair</button>
        </form>
    </div>
</header>
<main class="container">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <?php
}

function layoutFooter(): void
{
    ?>
</main>
<script src="assets/js/confirmar.js"></script>
<footer class="footer">Sistema de controle de estoque — projeto de portfólio</footer>
</body>
</html>
    <?php
}
