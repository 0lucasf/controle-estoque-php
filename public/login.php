<?php
require_once __DIR__ . '/../src/helpers.php';
iniciarSessao();
require_once __DIR__ . '/../src/Auth.php';

if (Auth::user() !== null) {
    redirect('index.php');
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $email = trim(texto($_POST['email'] ?? ''));
    $password = texto($_POST['password'] ?? '');

    $espera = loginBloqueadoSegundos($email);
    if ($email === '' || $password === '') {
        $error = 'Preencha e-mail e senha.';
    } elseif ($espera > 0) {
        http_response_code(429);
        header('Retry-After: ' . $espera);
        $error = 'Muitas tentativas de login. Aguarde ' . (int) ceil($espera / 60)
            . ' minuto(s) e tente de novo.';
    } elseif (credencialDemoBloqueada($email, $password)) {
        $error = 'Esta é a credencial de demonstração e ela só funciona '
            . 'em localhost. Troque a senha no banco para publicar.';
    } elseif (Auth::login($email, $password)) {
        registrarSucessoLogin($email);
        redirect('index.php');
    } else {
        registrarFalhaLogin($email);
        $error = 'E-mail ou senha incorretos.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar · Controle de Estoque</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="login-wrap">
    <form class="card login-card" method="post">
        <h1>Controle de Estoque</h1>
        <p class="muted">Entre para gerenciar os produtos da loja.</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <?= csrfField() ?>
        <label>
            E-mail
            <input type="email" name="email" required autofocus
                   value="<?= e(texto($_POST['email'] ?? '')) ?>">
        </label>
        <label>
            Senha
            <input type="password" name="password" required>
        </label>
        <button class="btn btn-primary btn-block" type="submit">Entrar</button>
    </form>
</main>
</body>
</html>
